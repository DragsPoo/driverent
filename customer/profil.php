<?php
// customer/profil.php
// Edit Profil Customer & Ganti Password - Customer Dashboard Access

require_once 'header.php';

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Ambil info detail customer & akun user saat ini
$user = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT u.*, c.hp, c.alamat FROM users u 
                                                   JOIN customers c ON u.id = c.user_id 
                                                   WHERE u.id = $user_id"));

// 1. UPDATE DETAIL PROFIL CUSTOMER
if (isset($_POST['update_profile'])) {
    $nama = escape($_POST['nama']);
    $email = escape($_POST['email']);
    $hp = escape($_POST['hp']);
    $alamat = escape($_POST['alamat']);

    if (empty($nama) || empty($email) || empty($hp) || empty($alamat)) {
        $error = 'Semua field wajib diisi!';
    } else {
        // Cek email duplikat
        $check_email = mysqli_query($koneksi, "SELECT id FROM users WHERE email = '$email' AND id != $user_id");
        if (mysqli_num_rows($check_email) > 0) {
            $error = 'Email sudah digunakan oleh akun lain!';
        } else {
            mysqli_begin_transaction($koneksi);
            try {
                // A. Update users
                mysqli_query($koneksi, "UPDATE users SET nama = '$nama', email = '$email' WHERE id = $user_id");

                // B. Update customers
                mysqli_query($koneksi, "UPDATE customers SET nama = '$nama', email = '$email', hp = '$hp', alamat = '$alamat' WHERE user_id = $user_id");

                mysqli_commit($koneksi);
                
                // Update Session
                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;

                log_activity($user_id, 'Update Profile', 'Memperbarui profil pribadi.');
                $_SESSION['swal_success'] = 'Profil berhasil diperbarui!';
                header("Location: profil.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $error = 'Gagal menyimpan perubahan profil.';
            }
        }
    }
}

// 2. UPDATE PASSWORD CUSTOMER
if (isset($_POST['update_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Semua field password wajib diisi!';
    } else if ($new_password !== $confirm_password) {
        $error = 'Konfirmasi password baru tidak cocok!';
    } else if (strlen($new_password) < 6) {
        $error = 'Password baru minimal harus 6 karakter!';
    } else {
        // Cek password lama
        if (password_verify($old_password, $user['password'])) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET password = '$hashed' WHERE id = $user_id";
            if (mysqli_query($koneksi, $sql)) {
                log_activity($user_id, 'Change Password', 'Mengubah password akun.');
                $_SESSION['swal_success'] = 'Password berhasil diubah!';
                header("Location: profil.php");
                exit;
            } else {
                $error = 'Gagal mengubah password.';
            }
        } else {
            $error = 'Password lama Anda salah!';
        }
    }
}
?>

<div class="row g-4">
    <!-- Panel Kiri: Edit Profil -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-4">
            <h5 class="font-weight-bold mb-4 text-primary"><i class="fa-solid fa-user-pen me-2"></i> Perbarui Detail Profil</h5>
            
            <?php if (!empty($error) && isset($_POST['update_profile'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: var(--radius-md); font-size: 13px;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label for="nama" class="form-label" style="font-size: 13px; font-weight: 500;">Nama Lengkap</label>
                    <input type="text" name="nama" id="nama" class="form-control" value="<?= htmlspecialchars($user['nama']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label" style="font-size: 13px; font-weight: 500;">Alamat Email</label>
                    <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="hp" class="form-label" style="font-size: 13px; font-weight: 500;">Nomor HP</label>
                    <input type="text" name="hp" id="hp" class="form-control" value="<?= htmlspecialchars($user['hp']); ?>" required>
                </div>
                <div class="mb-4">
                    <label for="alamat" class="form-label" style="font-size: 13px; font-weight: 500;">Alamat Rumah</label>
                    <textarea name="alamat" id="alamat" class="form-control" rows="3" required><?= htmlspecialchars($user['alamat']); ?></textarea>
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary px-4 font-weight-bold"><i class="fa-solid fa-floppy-disk me-2"></i> SIMPAN PROFIL</button>
            </form>
        </div>
    </div>

    <!-- Panel Kanan: Ganti Password -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-4">
            <h5 class="font-weight-bold mb-4 text-danger"><i class="fa-solid fa-key me-2"></i> Ganti Password Akun</h5>

            <?php if (!empty($error) && isset($_POST['update_password'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: var(--radius-md); font-size: 13px;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label for="old_password" class="form-label" style="font-size: 13px; font-weight: 500;">Password Saat Ini</label>
                    <input type="password" name="old_password" id="old_password" class="form-control" placeholder="Masukkan password sekarang" required>
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label" style="font-size: 13px; font-weight: 500;">Password Baru</label>
                    <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Minimal 6 karakter" required>
                </div>
                <div class="mb-4">
                    <label for="confirm_password" class="form-label" style="font-size: 13px; font-weight: 500;">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Ulangi password baru" required>
                </div>
                <button type="submit" name="update_password" class="btn btn-danger px-4 font-weight-bold"><i class="fa-solid fa-key me-2"></i> PERBARUI PASSWORD</button>
            </form>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
