<?php
// lupa_password.php
// Fitur reset password untuk user/customer DriveRent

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

// Fungsi Simulasi Panggilan API Eksternal untuk Reset Password (misal WhatsApp/Email Gateway API)
function send_api_notification($recipient, $name) {
    // Simulasi Payload API
    $api_url = "https://api.gateway.com/v1/send-message"; 
    $api_key = "MOCK_API_KEY_DRIVERENT_XYZ123";
    
    $payload = [
        'recipient' => $recipient,
        'message' => "Halo $name, Anda sedang melakukan permintaan reset password akun DriveRent Anda. Silakan isi form di halaman verifikasi untuk memperbarui kata sandi Anda."
    ];
    
    // PHP cURL Implementation (Siap pakai, tinggal ganti API Key & URL)
    /*
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    */
    
    // Catat pemanggilan API ke log aktivitas
    return true;
}

$error = '';
$step = 1; // Step 1: Input Email & HP, Step 2: Input Password Baru
$verified_user_id = 0;

if (isset($_POST['verifikasi'])) {
    $email = escape($_POST['email']);
    $hp = escape($_POST['hp']);

    if (empty($email) || empty($hp)) {
        $error = 'Email dan Nomor HP wajib diisi!';
    } else {
        // Cek apakah email dan HP cocok di tabel customer
        $query_check = "SELECT u.id, u.nama FROM users u 
                        JOIN customers c ON u.id = c.user_id 
                        WHERE u.email = '$email' AND c.hp = '$hp' AND u.role_id = 3";
        $result_check = mysqli_query($koneksi, $query_check);

        if (mysqli_num_rows($result_check) === 1) {
            $user_data = mysqli_fetch_assoc($result_check);
            $_SESSION['reset_user_id'] = $user_data['id'];
            
            // Simulasikan Pemanggilan API Eksternal
            send_api_notification($email, $user_data['nama']);
            log_activity($user_data['id'], 'API Reset Request', 'Mengirimkan notifikasi token reset via simulasi API Gateway.');
            
            $step = 2; // Pindah ke step input password baru
        } else {
            // Cek untuk Admin/Staff (verifikasi nama saja karena tidak ada HP di tabel customer)
            $query_admin = "SELECT id, nama FROM users WHERE email = '$email' AND nama = '$hp' AND (role_id = 1 OR role_id = 2)";
            $result_admin = mysqli_query($koneksi, $query_admin);

            if (mysqli_num_rows($result_admin) === 1) {
                $user_data = mysqli_fetch_assoc($result_admin);
                $_SESSION['reset_user_id'] = $user_data['id'];
                $step = 2;
            } else {
                $error = 'Data verifikasi tidak cocok dengan akun mana pun!';
            }
        }
    }
}

if (isset($_POST['reset_password'])) {
    $password_baru = $_POST['password_baru'];
    $konfirmasi = $_POST['konfirmasi'];
    $user_id = isset($_SESSION['reset_user_id']) ? intval($_SESSION['reset_user_id']) : 0;

    if ($user_id === 0) {
        $error = 'Sesi reset password habis. Silakan ulangi.';
        $step = 1;
    } else if (empty($password_baru) || empty($konfirmasi)) {
        $error = 'Password baru dan konfirmasi wajib diisi!';
        $step = 2;
    } else if ($password_baru !== $konfirmasi) {
        $error = 'Konfirmasi password baru tidak cocok!';
        $step = 2;
    } else if (strlen($password_baru) < 6) {
        $error = 'Password minimal harus 6 karakter!';
        $step = 2;
    } else {
        $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
        $query_update = "UPDATE users SET password = '$hashed_password' WHERE id = $user_id";
        
        if (mysqli_query($koneksi, $query_update)) {
            // Log Activity
            log_activity($user_id, 'Reset Password', 'Berhasil mereset password melalui fitur Lupa Password.');
            unset($_SESSION['reset_user_id']);
            $_SESSION['swal_success'] = 'Password berhasil diubah! Silakan login dengan password baru.';
            header("Location: login.php");
            exit;
        } else {
            $error = 'Gagal menyimpan password baru.';
            $step = 2;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - DriveRent</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --bg-gradient: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            --radius: 12px;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-gradient);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .reset-card {
            background: white;
            border-radius: var(--radius);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 420px;
            overflow: hidden;
        }
        .reset-header {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .reset-header h3 {
            font-weight: 700;
            margin-bottom: 5px;
        }
        .reset-body {
            padding: 35px 30px;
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
        .btn-primary {
            background: var(--primary);
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }
        .brand-icon {
            font-size: 32px;
            margin-bottom: 10px;
            color: #3b82f6;
        }
    </style>
</head>
<body>

    <div class="reset-card">
        <div class="reset-header">
            <div class="brand-icon text-white"><i class="fa-solid fa-key"></i></div>
            <h3>Reset Password</h3>
            <p class="mb-0 text-white-50" style="font-size: 13px;">DriveRent Account Recovery</p>
        </div>
        <div class="reset-body">
            <?php if (!empty($error)): ?>
                 <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 8px; font-size: 14px;">
                     <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $error; ?>
                     <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                 </div>
             <?php endif; ?>

             <?php if ($step === 1): ?>
                 <!-- STEP 1: VERIFIKASI IDENTITAS -->
                 <form action="" method="POST">
                     <p class="text-muted mb-4" style="font-size: 13px; line-height: 1.6;">Masukkan email terdaftar dan nomor HP Anda untuk melakukan verifikasi kepemilikan akun.</p>
                     
                     <div class="mb-3">
                         <label class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Email Terdaftar</label>
                         <div class="input-group">
                             <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 8px 0 0 8px;"><i class="fa-solid fa-envelope"></i></span>
                             <input type="email" class="form-control border-start-0" name="email" placeholder="nama@email.com" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                         </div>
                     </div>
                     
                     <div class="mb-4">
                         <label class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Nomor HP / Nama Lengkap</label>
                         <div class="input-group">
                             <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 8px 0 0 8px;"><i class="fa-solid fa-phone"></i></span>
                             <input type="text" class="form-control border-start-0" name="hp" placeholder="Customer: No HP | Admin: Nama" required value="<?= isset($_POST['hp']) ? htmlspecialchars($_POST['hp']) : ''; ?>">
                         </div>
                     </div>
                     
                     <button type="submit" name="verifikasi" class="btn btn-primary w-100 mb-3">VERIFIKASI AKUN</button>
                     <div class="text-center mt-3">
                         <a href="login.php" class="text-decoration-none text-muted" style="font-size: 13px;"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Login</a>
                     </div>
                 </form>
             <?php else: ?>
                 <!-- STEP 2: INPUT PASSWORD BARU -->
                 <form action="" method="POST">
                     <p class="text-success mb-4" style="font-size: 13px; font-weight: 500;"><i class="fa-solid fa-circle-check me-1"></i> Verifikasi berhasil! Silakan tentukan password baru Anda.</p>
                     
                     <div class="mb-3">
                         <label class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Password Baru</label>
                         <div class="input-group">
                             <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 8px 0 0 8px;"><i class="fa-solid fa-lock"></i></span>
                             <input type="password" class="form-control border-start-0" name="password_baru" placeholder="Minimal 6 karakter" required>
                         </div>
                     </div>
                     
                     <div class="mb-4">
                         <label class="form-label" style="font-weight: 500; font-size: 14px; color: #475569;">Konfirmasi Password Baru</label>
                         <div class="input-group">
                             <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 8px 0 0 8px;"><i class="fa-solid fa-lock"></i></span>
                             <input type="password" class="form-control border-start-0" name="konfirmasi" placeholder="Ulangi password baru" required>
                         </div>
                     </div>
                     
                     <button type="submit" name="reset_password" class="btn btn-primary w-100 mb-3">SIMPAN PASSWORD BARU</button>
                 </form>
             <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
