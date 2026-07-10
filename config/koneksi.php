<?php
// config/koneksi.php
// File konfigurasi database dan session global untuk DriveRent

// 1. Inisialisasi session jika belum berjalan & Set Timezone WIB (Asia/Jakarta)
ob_start();
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['user_id']) && !isset($_SESSION['login_time'])) {
    $_SESSION['login_time'] = date('d M Y, H:i');
}

// 2. Kredensial Database
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'driverent_db';

// 3. Membuat koneksi MySQLi
$koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Periksa koneksi
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset untuk menghindari masalah karakter khusus
mysqli_set_charset($koneksi, "utf8mb4");

// 4. Inisialisasi fungsi helper global
function query($sql) {
    global $koneksi;
    $result = mysqli_query($koneksi, $sql);
    $rows = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function escape($data) {
    global $koneksi;
    return mysqli_real_escape_string($koneksi, trim($data));
}

// Helper untuk format rupiah
function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Helper untuk mencatat log aktivitas
function log_activity($user_id, $aktivitas, $detail) {
    global $koneksi;
    $user_id = $user_id ? intval($user_id) : 'NULL';
    $aktivitas = escape($aktivitas);
    $detail = escape($detail);
    
    $sql = "INSERT INTO activity_log (user_id, aktivitas, detail) VALUES ($user_id, '$aktivitas', '$detail')";
    mysqli_query($koneksi, $sql);
}

// 5. Konfigurasi Google OAuth Client
define('GOOGLE_CLIENT_ID', '589738823545-g63f4cn3kup11ul1bmb1iipuch36m2qp.apps.googleusercontent.com');

// Deteksi base URL secara dinamis agar otomatis berjalan di localhost:8000 maupun htdocs/driverent
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$script_name = $_SERVER['SCRIPT_NAME'];
$dir = dirname($script_name);
// Jika dipanggil dari dalam subfolder 'config', naikkan satu level
if (basename($dir) == 'config') {
    $dir = dirname($dir);
}
$base_url = $protocol . $host . rtrim($dir, '/\\') . '/';
define('BASE_URL', $base_url);
define('GOOGLE_REDIRECT_URL', $base_url . 'auth-google.php');
?>
