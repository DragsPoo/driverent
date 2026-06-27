<?php
// logout.php
// Mengakhiri sesi user di DriveRent

require_once 'config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $nama = $_SESSION['nama'];
    
    // Catat log keluar
    log_activity($user_id, 'Logout', 'User ' . $nama . ' keluar dari sistem.');
}

// Hapus semua data session
session_unset();
session_destroy();

// Redirect ke halaman login
header("Location: login.php");
exit;
?>
