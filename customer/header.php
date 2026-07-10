<?php
// customer/header.php
// Header layout dan kontrol akses untuk dashboard Customer

require_once '../config/koneksi.php';

// Proteksi halaman: Cek login & role (Customer = 3)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 3) {
    $_SESSION['error'] = 'Anda harus login terlebih dahulu!';
    header("Location: ../login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];
$user_name = $_SESSION['nama'];
$current_page = basename($_SERVER['PHP_SELF']);

// Ambil info detail customer
$customer = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM customers WHERE id = $customer_id"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - DriveRent</title>
    <!-- Google Fonts Poppins & Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- DataTables Bootstrap 5 CSS -->
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Custom Style -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<div class="dashboard-wrapper">
    <!-- Sidebar -->
    <nav id="sidebar" class="no-print">
        <div class="sidebar-header">
            <a href="../index.php" class="text-white text-decoration-none d-flex align-items-center">
                <i class="fa-solid fa-car-side text-primary me-2 fs-4"></i>
                <span class="fs-4 font-weight-bold" style="font-family: 'Poppins', sans-serif;">DriveRent</span>
            </a>
            <div class="text-muted mt-2" style="font-size: 11px;">
                <i class="fa-solid fa-circle text-success me-1" style="font-size: 8px;"></i> Member: <?= htmlspecialchars($user_name); ?>
            </div>
        </div>

        <ul class="sidebar-menu">
            <li class="menu-header">Menu Customer</li>
            
            <li class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                <a href="dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            </li>
            
            <li class="menu-item <?= ($current_page == 'rental_saya.php') ? 'active' : ''; ?>">
                <a href="rental_saya.php"><i class="fa-solid fa-calendar-days"></i> Rental Saya</a>
            </li>
            
            <li class="menu-item <?= ($current_page == 'riwayat.php') ? 'active' : ''; ?>">
                <a href="riwayat.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Sewa</a>
            </li>
            
            <li class="menu-item <?= ($current_page == 'profil.php') ? 'active' : ''; ?>">
                <a href="profil.php"><i class="fa-solid fa-user-circle"></i> Profil Saya</a>
            </li>
            
            <li class="menu-item <?= ($current_page == 'testimoni.php') ? 'active' : ''; ?>">
                <a href="testimoni.php"><i class="fa-solid fa-comment-dots"></i> Testimoni Saya</a>
            </li>

            <li class="menu-header">Navigasi Luar</li>
            <li class="menu-item">
                <a href="../index.php"><i class="fa-solid fa-house"></i> Halaman Utama</a>
            </li>
            <li class="menu-item">
                <a href="../logout.php" class="text-danger"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
            </li>
        </ul>
    </nav>

    <!-- Main Content Panel -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar no-print">
            <div class="d-flex align-items-center">
                <button id="sidebarToggle" class="btn btn-link text-dark p-0 me-3 d-lg-none" style="font-size: 20px;">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h4 class="mb-0 font-weight-bold" style="font-family: 'Poppins', sans-serif;">
                    <?php 
                    if($current_page == 'dashboard.php') echo 'Dashboard Customer';
                    else if($current_page == 'rental_saya.php') echo 'Pemesanan Rental Aktif';
                    else if($current_page == 'riwayat.php') echo 'Riwayat Transaksi Sewa';
                    else if($current_page == 'profil.php') echo 'Manajemen Profil & Akun';
                    else if($current_page == 'testimoni.php') echo 'Testimoni & Ulasan';
                    else echo 'DriveRent Member Area';
                    ?>
                </h4>
            </div>
            <div class="d-flex align-items-center">
                <span class="me-3 text-muted d-none d-md-inline" style="font-size: 13px;">Status Member: <strong class="text-success"><?= $customer['status']; ?></strong></span>
                <?php if (!empty($_SESSION['foto']) && file_exists('../assets/img/avatar/' . $_SESSION['foto'])): ?>
                    <img src="../assets/img/avatar/<?= $_SESSION['foto']; ?>" class="rounded-circle shadow-sm" style="width: 40px; height: 40px; object-fit: cover; border: 2px solid var(--primary);">
                <?php else: ?>
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-weight: 700;">
                        <?= strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Flash Alerts -->
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show no-print mb-4 shadow-sm" role="alert" style="border-radius: var(--radius-md);">
                <i class="fa-solid fa-circle-check me-2"></i> <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show no-print mb-4 shadow-sm" role="alert" style="border-radius: var(--radius-md);">
                <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
