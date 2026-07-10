<?php
// admin/header.php
// Header layout dan kontrol akses untuk dashboard Admin & Staff

require_once '../config/koneksi.php';

// Proteksi halaman: Cek login & role (Admin = 1, Staff = 2)
if (!isset($_SESSION['role_id']) || ($_SESSION['role_id'] != 1 && $_SESSION['role_id'] != 2)) {
    $_SESSION['error'] = 'Anda tidak memiliki hak akses ke halaman dashboard!';
    header("Location: ../login.php");
    exit;
}

$role_id = $_SESSION['role_id'];
$user_name = $_SESSION['nama'];
$user_role_name = $_SESSION['role_nama'];
$current_page = basename($_SERVER['PHP_SELF']);
$page_query = isset($_GET['type']) ? $_GET['type'] : '';

// Hitung item pending untuk lencana notifikasi
$pending_pay = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pembayaran WHERE status_pembayaran = 'Belum bayar' AND bukti_pembayaran IS NOT NULL"))['total'] ?? 0;
$pending_rent = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM rental WHERE status = 'Booking'"))['total'] ?? 0;
$pending_testi = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM testimoni WHERE status = 'Nonaktif'"))['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveRent Dashboard - <?= $user_role_name; ?></title>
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
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <i class="fa-solid fa-circle text-success me-1" style="font-size: 8px;"></i> <?= htmlspecialchars($user_name); ?> (<?= $user_role_name; ?>)
            </div>
        </div>

        <ul class="sidebar-menu">
            <!-- Dashboard -->
            <li class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                <a href="dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            </li>

            <!-- MASTER DATA (Hanya Admin) -->
            <?php if ($role_id == 1): ?>
                <li class="menu-header">Master Data</li>
                <li class="menu-item <?= ($current_page == 'user.php') ? 'active' : ''; ?>">
                    <a href="user.php"><i class="fa-solid fa-user-gear"></i> User</a>
                </li>
                <li class="menu-item <?= ($current_page == 'customer.php') ? 'active' : ''; ?>">
                    <a href="customer.php"><i class="fa-solid fa-users"></i> Customer</a>
                </li>
                <li class="menu-item <?= ($current_page == 'kendaraan.php') ? 'active' : ''; ?>">
                    <a href="kendaraan.php"><i class="fa-solid fa-car"></i> Kendaraan</a>
                </li>
                <li class="menu-item <?= ($current_page == 'kategori.php') ? 'active' : ''; ?>">
                    <a href="kategori.php"><i class="fa-solid fa-tags"></i> Kategori</a>
                </li>
            <?php endif; ?>

            <!-- TRANSAKSI -->
            <li class="menu-header">Transaksi</li>
            <li class="menu-item <?= ($current_page == 'rental.php') ? 'active' : ''; ?>">
                <a href="rental.php" class="d-flex justify-content-between align-items-center">
                    <span><i class="fa-solid fa-calendar-days"></i> Rental</span>
                    <?php if ($pending_rent > 0): ?>
                        <span class="badge rounded-pill bg-primary" style="font-size: 10px; padding: 2px 6px;"><?= $pending_rent; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'pembayaran.php') ? 'active' : ''; ?>">
                <a href="pembayaran.php" class="d-flex justify-content-between align-items-center">
                    <span><i class="fa-solid fa-money-bill-wave"></i> Pembayaran</span>
                    <?php if ($pending_pay > 0): ?>
                        <span class="badge rounded-pill bg-warning text-dark" style="font-size: 10px; padding: 2px 6px;"><?= $pending_pay; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="menu-item <?= ($current_page == 'pengembalian.php') ? 'active' : ''; ?>">
                <a href="pengembalian.php"><i class="fa-solid fa-rotate-left"></i> Pengembalian</a>
            </li>

            <!-- WEBSITE CMS (Hanya Admin) -->
            <?php if ($role_id == 1): ?>
                <li class="menu-header">Website Content</li>
                <li class="menu-item <?= ($current_page == 'promo.php') ? 'active' : ''; ?>">
                    <a href="promo.php"><i class="fa-solid fa-ticket"></i> Promo</a>
                </li>
                <li class="menu-item <?= ($current_page == 'testimoni.php') ? 'active' : ''; ?>">
                    <a href="testimoni.php" class="d-flex justify-content-between align-items-center">
                        <span><i class="fa-solid fa-comments"></i> Testimoni</span>
                        <?php if ($pending_testi > 0): ?>
                            <span class="badge rounded-pill bg-danger" style="font-size: 10px; padding: 2px 6px;"><?= $pending_testi; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endif; ?>

            <!-- LAPORAN -->
            <li class="menu-header">Laporan</li>
            <li class="menu-item <?= ($current_page == 'laporan.php' && $page_query == 'keuangan') ? 'active' : ''; ?>">
                <a href="laporan.php?type=keuangan"><i class="fa-solid fa-file-invoice-dollar"></i> Laporan Keuangan</a>
            </li>
            <li class="menu-item <?= ($current_page == 'laporan.php' && $page_query == 'kendaraan') ? 'active' : ''; ?>">
                <a href="laporan.php?type=kendaraan"><i class="fa-solid fa-file-excel"></i> Laporan Kendaraan</a>
            </li>

            <!-- SETTING -->
            <li class="menu-header">Pengaturan</li>
            <?php if ($role_id == 1): ?>
                <li class="menu-item <?= ($current_page == 'log.php') ? 'active' : ''; ?>">
                    <a href="log.php"><i class="fa-solid fa-clock-rotate-left"></i> Log Aktivitas</a>
                </li>
            <?php endif; ?>
            <li class="menu-item <?= ($current_page == 'profil.php') ? 'active' : ''; ?>">
                <a href="profil.php"><i class="fa-solid fa-user-circle"></i> Profil & Password</a>
            </li>
            <li class="menu-item">
                <a href="../logout.php" class="text-danger"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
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
                    // Dynamically resolve dashboard module titles
                    if($current_page == 'dashboard.php') echo 'Dashboard Rekapitulasi';
                    else if($current_page == 'user.php') echo 'Manajemen Akun User';
                    else if($current_page == 'customer.php') echo 'Manajemen Data Pelanggan';
                    else if($current_page == 'kendaraan.php') echo 'Manajemen Armada Kendaraan';
                    else if($current_page == 'kategori.php') echo 'Master Kategori Mobil';
                    else if($current_page == 'rental.php') echo 'Transaksi Rental Mobil';
                    else if($current_page == 'pembayaran.php') echo 'Verifikasi Pembayaran';
                    else if($current_page == 'pengembalian.php') echo 'Pencatatan Pengembalian & Denda';
                    else if($current_page == 'promo.php') echo 'Manajemen Promo Website';
                    else if($current_page == 'testimoni.php') echo 'Moderasi Testimoni Pelanggan';
                    else if($current_page == 'laporan.php') echo 'Laporan Sistem';
                    else if($current_page == 'log.php') echo 'Log Aktivitas Sistem';
                    else if($current_page == 'profil.php') echo 'Pengaturan Profil Pengguna';
                    else echo 'DriveRent Admin';
                    ?>
                </h4>
            </div>
            <div class="d-flex align-items-center">
                <span class="me-3 text-muted d-none d-md-inline" style="font-size: 13px;">Login Terakhir: <?= isset($_SESSION['login_time']) ? $_SESSION['login_time'] : date('d M Y, H:i'); ?> WIB</span>
                <a href="../index.php" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3 me-2"><i class="fa-solid fa-globe me-1"></i> Buka Website</a>
                <?php if (!empty($_SESSION['foto']) && file_exists('../assets/img/avatar/' . $_SESSION['foto'])): ?>
                    <img src="../assets/img/avatar/<?= $_SESSION['foto']; ?>" class="rounded-circle shadow-sm" style="width: 40px; height: 40px; object-fit: cover; border: 2px solid var(--primary);">
                <?php else: ?>
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-weight: 700;">
                        <?= strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Flash Alert Handler -->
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
