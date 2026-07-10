<?php
// auth-google.php
// Handler Callback untuk Google Sign-In (Google Identity Services)

require_once 'config/koneksi.php';

// Fungsi helper untuk mendecode JWT Google ID Token tanpa library external
function decode_google_id_token($token) {
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return false;
    }
    
    // Ambil bagian payload (indeks ke-1)
    $payload = $parts[1];
    
    // Decode base64url ke base64 standar
    $base64 = strtr($payload, '-_', '+/');
    $decoded_json = base64_decode($base64);
    
    if (!$decoded_json) {
        return false;
    }
    
    return json_decode($decoded_json, true);
}

// Cek apakah ini simulasi API Google Auth
if (isset($_GET['action']) && $_GET['action'] == 'simulate') {
    $email = 'demo.google@gmail.com';
    $nama = 'Demo Google User';
    
    mysqli_begin_transaction($koneksi);
    try {
        // Cek apakah email user sudah terdaftar di database
        $query_check = "SELECT u.*, r.nama_role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.email = '$email'";
        $result_check = mysqli_query($koneksi, $query_check);
        
        if (mysqli_num_rows($result_check) === 1) {
            $user = mysqli_fetch_assoc($result_check);
            if ($user['status'] == 'Nonaktif') {
                $_SESSION['error'] = 'Akun simulasi Google Anda telah dinonaktifkan oleh admin.';
                header("Location: login.php");
                exit;
            }
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role_nama'] = $user['nama_role'];
            $_SESSION['foto'] = $user['foto'];
            
            if ($user['role_id'] == 3) {
                $query_cust = "SELECT id FROM customers WHERE user_id = " . $user['id'];
                $result_cust = mysqli_query($koneksi, $query_cust);
                if (mysqli_num_rows($result_cust) === 1) {
                    $cust = mysqli_fetch_assoc($result_cust);
                    $_SESSION['customer_id'] = $cust['id'];
                }
            }
            log_activity($user['id'], 'Login Google (Simulasi)', 'User login menggunakan akun Google simulasi.');
        } else {
            // Register otomatis
            $random_password = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT);
            $query_insert_user = "INSERT INTO users (nama, email, password, role_id, status) VALUES ('$nama', '$email', '$random_password', 3, 'Aktif')";
            mysqli_query($koneksi, $query_insert_user);
            $user_id = mysqli_insert_id($koneksi);
            
            $query_insert_cust = "INSERT INTO customers (user_id, nama, email, hp, alamat, status) VALUES ($user_id, '$nama', '$email', '08123456789', 'Jl. Simulasi Google No. 1', 'Aktif')";
            mysqli_query($koneksi, $query_insert_cust);
            $customer_id = mysqli_insert_id($koneksi);
            
            $_SESSION['user_id'] = $user_id;
            $_SESSION['nama'] = $nama;
            $_SESSION['email'] = $email;
            $_SESSION['role_id'] = 3;
            $_SESSION['role_nama'] = 'Customer';
            $_SESSION['customer_id'] = $customer_id;
            $_SESSION['foto'] = NULL;
            
            log_activity($user_id, 'Register Google (Simulasi)', 'User terdaftar otomatis menggunakan akun Google simulasi.');
        }
        
        mysqli_commit($koneksi);
        $_SESSION['swal_success'] = 'Berhasil masuk secara instan menggunakan Akun Google Simulasi!';
        header("Location: customer/dashboard.php");
        exit;
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['error'] = 'Gagal mengautentikasi akun Google Simulasi.';
        header("Location: login.php");
        exit;
    }
}

// Cek apakah ada POST credential dari Google
if (isset($_POST['credential'])) {
    $id_token = $_POST['credential'];
    $user_data = decode_google_id_token($id_token);

    if ($user_data && isset($user_data['email'])) {
        $email = escape($user_data['email']);
        $nama = escape($user_data['name']);
        
        // Mulai transaksi database
        mysqli_begin_transaction($koneksi);
        
        try {
            // 1. Cek apakah email user sudah terdaftar di database
            $query_check = "SELECT u.*, r.nama_role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.email = '$email'";
            $result_check = mysqli_query($koneksi, $query_check);
            
            if (mysqli_num_rows($result_check) === 1) {
                // USER SUDAH ADA -> LANGSUNG LOGIN
                $user = mysqli_fetch_assoc($result_check);
                
                if ($user['status'] == 'Nonaktif') {
                    $_SESSION['error'] = 'Akun Anda telah dinonaktifkan oleh admin.';
                    header("Location: login.php");
                    exit;
                }
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['role_nama'] = $user['nama_role'];
                $_SESSION['foto'] = $user['foto'];
                
                // Jika perannya Customer, ambil customer_id nya
                if ($user['role_id'] == 3) {
                    $query_cust = "SELECT id FROM customers WHERE user_id = " . $user['id'];
                    $result_cust = mysqli_query($koneksi, $query_cust);
                    if (mysqli_num_rows($result_cust) === 1) {
                        $cust = mysqli_fetch_assoc($result_cust);
                        $_SESSION['customer_id'] = $cust['id'];
                    }
                }
                
                log_activity($user['id'], 'Login Google', 'User login menggunakan akun Google.');
                
            } else {
                // USER BELUM ADA -> DAFTAR OTOMATIS (Registrasi via Google)
                // Buat password acak karena login menggunakan Google OAuth
                $random_password = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT);
                
                // 1. Insert ke users (default role_id 3 = Customer)
                $query_insert_user = "INSERT INTO users (nama, email, password, role_id, status) VALUES ('$nama', '$email', '$random_password', 3, 'Aktif')";
                mysqli_query($koneksi, $query_insert_user);
                $user_id = mysqli_insert_id($koneksi);
                
                // 2. Insert ke customers
                $query_insert_cust = "INSERT INTO customers (user_id, nama, email, hp, alamat, status) VALUES ($user_id, '$nama', '$email', '-', '-', 'Aktif')";
                mysqli_query($koneksi, $query_insert_cust);
                $customer_id = mysqli_insert_id($koneksi);
                
                // Set Session login
                $_SESSION['user_id'] = $user_id;
                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;
                $_SESSION['role_id'] = 3;
                $_SESSION['role_nama'] = 'Customer';
                $_SESSION['customer_id'] = $customer_id;
                $_SESSION['foto'] = NULL;
                
                log_activity($user_id, 'Register Google', 'User terdaftar otomatis menggunakan akun Google.');
            }
            
            mysqli_commit($koneksi);
            
            // Redirect sesuai peran
            if ($_SESSION['role_id'] == 1 || $_SESSION['role_id'] == 2) {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: customer/dashboard.php");
            }
            exit;
            
        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $_SESSION['error'] = 'Gagal mengautentikasi akun Google Anda.';
            header("Location: login.php");
            exit;
        }
    } else {
        $_SESSION['error'] = 'Token Google tidak valid.';
        header("Location: login.php");
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}
?>
