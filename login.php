<?php
// login.php
// Halaman login multi-user DriveRent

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

if (isset($_POST['login'])) {
    $email = escape($_POST['email']);
    $password = $_POST['password']; // Jangan escape password karena akan di-hash
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        $error = 'Email dan Password wajib diisi!';
    } else {
        $query_user = "SELECT u.*, r.nama_role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.email = '$email'";
        $result_user = mysqli_query($koneksi, $query_user);

        if (mysqli_num_rows($result_user) === 1) {
            $user = mysqli_fetch_assoc($result_user);
            
            if ($user['status'] == 'Nonaktif') {
                $error = 'Akun Anda telah dinonaktifkan oleh admin.';
            } else if (password_verify($password, $user['password'])) {
                // Set Session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['role_nama'] = $user['nama_role'];
                $_SESSION['foto'] = $user['foto'];

                // Jika customer, ambil data customer_id
                if ($user['role_id'] == 3) {
                    $query_cust = "SELECT id FROM customers WHERE user_id = " . $user['id'];
                    $result_cust = mysqli_query($koneksi, $query_cust);
                    if (mysqli_num_rows($result_cust) === 1) {
                        $cust = mysqli_fetch_assoc($result_cust);
                        $_SESSION['customer_id'] = $cust['id'];
                    }
                }

                // Log Activity
                log_activity($user['id'], 'Login', 'User ' . $user['nama'] . ' berhasil masuk.');

                // Redirect berdasarkan role
                if ($user['role_id'] == 1 || $user['role_id'] == 2) {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: customer/dashboard.php");
                }
                exit;
            } else {
                $error = 'Password salah!';
            }
        } else {
            $error = 'Email tidak terdaftar!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - DriveRent</title>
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
        }
        .login-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            background: #ffffff;
            overflow: hidden;
            width: 100%;
            max-width: 420px;
        }
        .login-header {
            background: var(--primary);
            padding: 40px 30px;
            text-align: center;
            color: white;
            position: relative;
        }
        .login-header h3 {
            font-weight: 700;
            margin: 0;
        }
        .login-header p {
            margin: 10px 0 0;
            opacity: 0.8;
            font-size: 14px;
        }
        .login-body {
            padding: 40px 30px;
        }
        .form-control {
            border-radius: 8px;
            padding: 12px 16px;
            border: 1px solid #e2e8f0;
            font-size: 14px;
        }
        .form-control:focus {
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15);
            border-color: var(--primary);
        }
        .btn-login {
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
        .btn-login:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }
        .brand-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

    <!-- Tombol Kembali ke Beranda -->
    <a href="index.php" class="btn btn-white shadow-sm border position-absolute top-0 start-0 m-4 d-flex align-items-center btn-back-home" style="border-radius: 50px; font-size: 13px; font-weight: 500; color: #475569; z-index: 1000; background: white; padding: 8px 16px; text-decoration: none;">
        <i class="fa-solid fa-arrow-left me-2 text-primary"></i> Kembali ke Beranda
    </a>

    <div class="login-card">
        <div class="login-header">
            <div class="brand-icon"><i class="fa-solid fa-car-side"></i></div>
            <h3>DriveRent</h3>
            <p>Sistem Informasi Manajemen & Rental Mobil</p>
        </div>
        <div class="login-body">
            <?php if (!empty($error)): ?>
                 <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 8px; font-size: 14px;">
                     <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $error; ?>
                     <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                 </div>
             <?php endif; ?>
              <?php if (isset($_SESSION['success'])): ?>
                  <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 8px; font-size: 14px;">
                      <i class="fa-solid fa-circle-check me-2"></i> <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>
              <?php endif; ?>
              <?php if (isset($_SESSION['error'])): ?>
                  <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 8px; font-size: 14px;">
                      <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>
              <?php endif; ?>

             <form action="" method="POST">
                 <div class="mb-3">
                     <label for="email" class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Email</label>
                     <div class="input-group">
                         <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 8px 0 0 8px;"><i class="fa-solid fa-envelope"></i></span>
                         <input type="email" class="form-control border-start-0" id="email" name="email" placeholder="nama@email.com" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                     </div>
                 </div>
                 <div class="mb-4">
                     <div class="d-flex justify-content-between mb-1">
                         <label for="password" class="form-label mb-0" style="font-weight: 500; font-size: 14px; color: #475569;">Password</label>
                         <a href="lupa_password.php" class="text-primary" style="font-size: 13px; text-decoration: none; font-weight: 500;">Lupa Password?</a>
                     </div>
                     <div class="input-group">
                         <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 8px 0 0 8px;"><i class="fa-solid fa-lock"></i></span>
                         <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="Masukkan password Anda" required>
                     </div>
                 </div>
                 <div class="mb-4 d-flex justify-content-between align-items-center">
                     <div class="form-check">
                         <input type="checkbox" class="form-check-input" id="remember" name="remember">
                         <label class="form-check-label text-muted" for="remember" style="font-size: 13px;">Remember me</label>
                     </div>
                 </div>
                 <button type="submit" name="login" class="btn btn-login mb-3">MASUK</button>
             </form>
             
             <!-- Divider -->
             <div class="position-relative my-4 text-center">
                 <hr class="text-muted opacity-25">
                 <span class="position-absolute top-50 start-50 translate-middle bg-white px-2 text-muted" style="font-size: 12px; font-weight: 600;">ATAU MASUK DENGAN</span>
             </div>
             
             <!-- Google Sign In Button (Real Google Identity Services API) -->
             <div class="d-flex flex-column align-items-center">
                 <div id="g_id_onload"
                      data-client_id="<?= GOOGLE_CLIENT_ID; ?>"
                      data-context="signin"
                      data-ux_mode="redirect"
                      data-login_uri="<?= GOOGLE_REDIRECT_URL; ?>"
                      data-auto_prompt="false">
                 </div>
                 <div class="g_id_signin"
                      data-type="standard"
                      data-shape="rectangular"
                      data-theme="outline"
                      data-text="signin_with"
                      data-size="large"
                      data-logo_alignment="left"
                      data-width="360">
                 </div>
                 
                 <!-- Backup / Mode Simulasi Link -->
                 <div class="mt-3">
                     <a href="auth-google.php?action=simulate" class="text-muted text-decoration-none" style="font-size: 12px; font-weight: 500;">
                         <i class="fa-solid fa-flask me-1"></i> Mode Simulasi (Untuk Pengujian)
                     </a>
                 </div>
             </div>

             <div class="text-center mt-4">
                 <span class="text-muted" style="font-size: 13px;">Belum punya akun? <a href="register.php" class="text-primary font-weight-bold" style="text-decoration: none;">Daftar di sini</a></span>
             </div>
         </div>
     </div>

      <!-- Google Sign In Script -->
      <script src="https://accounts.google.com/gsi/client" async defer></script>
     <!-- Bootstrap JS Bundle -->
     <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
