<?php
// register.php
// Halaman register customer DriveRent

require_once 'config/koneksi.php';

// Redirect jika sudah login
if (isset($_SESSION['role_id'])) {
    if ($_SESSION['role_id'] == 1 || $_SESSION['role_id'] == 2) {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: customer/dashboard.php");
    }
    exit;
}

$error = '';
$success = '';

if (isset($_POST['register'])) {
    $nama = escape($_POST['nama']);
    $email = escape($_POST['email']);
    $hp = escape($_POST['hp']);
    $alamat = escape($_POST['alamat']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validasi
    if (empty($nama) || empty($email) || empty($hp) || empty($alamat) || empty($password) || empty($confirm_password)) {
        $error = 'Semua field wajib diisi!';
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } else if ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok!';
    } else if (strlen($password) < 6) {
        $error = 'Password minimal harus 6 karakter!';
    } else {
        // Cek apakah email sudah terdaftar
        $query_check = "SELECT id FROM users WHERE email = '$email'";
        $result_check = mysqli_query($koneksi, $query_check);

        if (mysqli_num_rows($result_check) > 0) {
            $error = 'Email ini sudah terdaftar!';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Mulai Transaksi database untuk menjaga integritas data users & customers
            mysqli_begin_transaction($koneksi);

            try {
                // 1. Insert ke users (role_id 3 = Customer)
                $query_user = "INSERT INTO users (nama, email, password, role_id, status) VALUES ('$nama', '$email', '$hashed_password', 3, 'Aktif')";
                mysqli_query($koneksi, $query_user);
                $user_id = mysqli_insert_id($koneksi);

                // 2. Insert ke customers
                $query_cust = "INSERT INTO customers (user_id, nama, email, hp, alamat, status) VALUES ($user_id, '$nama', '$email', '$hp', '$alamat', 'Aktif')";
                mysqli_query($koneksi, $query_cust);

                // Commit Transaksi
                mysqli_commit($koneksi);

                // Log Activity
                log_activity($user_id, 'Registration', 'Registrasi customer baru: ' . $nama);

                $_SESSION['success'] = 'Pendaftaran berhasil! Silakan login.';
                header("Location: login.php");
                exit;
            } catch (Exception $e) {
                // Rollback jika gagal
                mysqli_rollback($koneksi);
                $error = 'Terjadi kesalahan sistem, pendaftaran gagal.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - DriveRent</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom Style -->
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 0;
        }
        .register-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            background: #ffffff;
            overflow: hidden;
            width: 100%;
            max-width: 520px;
        }
        .register-header {
            background: var(--primary);
            padding: 30px;
            text-align: center;
            color: white;
        }
        .register-header h3 {
            font-weight: 700;
            margin: 0;
        }
        .register-header p {
            margin: 10px 0 0;
            opacity: 0.8;
            font-size: 14px;
        }
        .register-body {
            padding: 30px;
        }
        .form-control {
            border-radius: 8px;
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
            font-size: 14px;
        }
        .form-control:focus {
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15);
            border-color: var(--primary);
        }
        .btn-register {
            background: var(--primary);
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            font-size: 15px;
            color: white;
            width: 100%;
            transition: all 0.3s;
        }
        .btn-register:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }
        .brand-icon {
            font-size: 32px;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>

    <!-- Tombol Kembali ke Beranda -->
    <a href="index.php" class="btn btn-white shadow-sm border position-absolute top-0 start-0 m-4 d-flex align-items-center btn-back-home" style="border-radius: 50px; font-size: 13px; font-weight: 500; color: #475569; z-index: 1000; background: white; padding: 8px 16px; text-decoration: none;">
        <i class="fa-solid fa-arrow-left me-2 text-primary"></i> Kembali ke Beranda
    </a>

    <div class="register-card">
        <div class="register-header">
            <div class="brand-icon"><i class="fa-solid fa-car-side"></i></div>
            <h3>Daftar Akun</h3>
            <p>Buat akun DriveRent Anda untuk mulai menyewa kendaraan</p>
        </div>
        <div class="register-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 8px; font-size: 14px;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 8px; font-size: 14px;">
                    <i class="fa-solid fa-circle-check me-2"></i> <?= $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nama" class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Nama Lengkap</label>
                        <input type="text" class="form-control" id="nama" name="nama" placeholder="Masukkan nama" required value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Email</label>
                        <input type="email" class="form-control" id="email" name="email" placeholder="nama@email.com" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="hp" class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Nomor HP</label>
                    <input type="text" class="form-control" id="hp" name="hp" placeholder="Contoh: 081234567890" required value="<?= isset($_POST['hp']) ? htmlspecialchars($_POST['hp']) : ''; ?>">
                </div>

                <div class="mb-3">
                    <label for="alamat" class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Alamat</label>
                    <textarea class="form-control" id="alamat" name="alamat" rows="2" placeholder="Masukkan alamat lengkap Anda" required><?= isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : ''; ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Password</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Min. 6 karakter" required>
                    </div>
                    <div class="col-md-6 mb-4">
                        <label for="confirm_password" class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Konfirmasi Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Ulangi password" required>
                    </div>
                </div>

                <button type="submit" name="register" class="btn btn-register mb-3">DAFTAR SEKARANG</button>
            </form>
            
            <!-- Divider -->
            <div class="position-relative my-4 text-center">
                <hr class="text-muted opacity-25">
                <span class="position-absolute top-50 start-50 translate-middle bg-white px-2 text-muted" style="font-size: 12px; font-weight: 600;">ATAU DAFTAR DENGAN</span>
            </div>
            
            <!-- Google Sign In Button Container -->
            <div id="g_id_onload"
                 data-client_id="<?= GOOGLE_CLIENT_ID; ?>"
                 data-context="signup"
                 data-ux_mode="redirect"
                 data-login_uri="<?= GOOGLE_REDIRECT_URL; ?>"
                 data-auto_prompt="false">
            </div>
            <div class="g_id_signin d-flex justify-content-center"
                 data-type="standard"
                 data-shape="rectangular"
                 data-theme="outline"
                 data-text="signup_with"
                 data-size="large"
                 data-logo_alignment="left"
                 data-width="360">
            </div>

            <div class="text-center mt-4">
                <span class="text-muted" style="font-size: 13px;">Sudah punya akun? <a href="login.php" class="text-primary font-weight-bold" style="text-decoration: none;">Login di sini</a></span>
            </div>
        </div>
    </div>

    <!-- Google Sign In Script -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
