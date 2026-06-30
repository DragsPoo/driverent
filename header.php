<?php
// header.php
// Header publik bersama untuk halaman depan DriveRent

require_once 'config/koneksi.php';
$current_page = basename($_SERVER['PHP_SELF']);

// Query jumlah dinamis untuk navbar badge
$count_mobil = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kendaraan WHERE status = 'Tersedia'"))['total'] ?? 0;
$today_date = date('Y-m-d');
$count_promo = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM promo WHERE tanggal_mulai <= '$today_date' AND tanggal_selesai >= '$today_date'"))['total'] ?? 0;
$count_testi = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM testimoni WHERE status = 'Aktif'"))['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveRent - Sistem Informasi Manajemen & Rental Mobil</title>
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
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            background: white !important;
            padding: 15px 0;
        }
        .nav-link {
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.5px;
            color: #475569 !important;
            padding: 8px 14px !important;
            transition: color 0.2s;
        }
        .nav-link:hover, .nav-link.active {
            color: var(--primary) !important;
        }
        .btn-nav-login {
            border: 1px solid var(--primary);
            color: var(--primary);
            border-radius: var(--radius-md);
            padding: 6px 18px;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-nav-login:hover {
            background: var(--primary);
            color: white !important;
        }
        .btn-nav-register {
            background: var(--primary);
            color: white !important;
            border-radius: var(--radius-md);
            padding: 6px 18px;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.2s;
            margin-left: 10px;
        }
        .btn-nav-register:hover {
            background: var(--primary-hover);
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php" style="font-size: 1.25rem;">
                <i class="fa-solid fa-car-side me-2"></i> DriveRent
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center">
                    <li class="nav-item">
                        <a class="nav-link <?= ($current_page == 'index.php' && !strpos($_SERVER['REQUEST_URI'], '#')) ? 'active' : ''; ?>" href="index.php">HOME</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($current_page == 'tentang.php') ? 'active' : ''; ?>" href="tentang.php">TENTANG</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($current_page == 'mobil.php' || $current_page == 'detail.php') ? 'active' : ''; ?>" href="mobil.php">
                            DAFTAR MOBIL
                            <?php if ($count_mobil > 0): ?>
                                <span class="badge rounded-pill bg-primary ms-1" style="font-size: 9px; padding: 2px 5px; vertical-align: middle;"><?= $count_mobil; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($current_page == 'promo.php') ? 'active' : ''; ?>" href="promo.php">
                            PROMO
                            <?php if ($count_promo > 0): ?>
                                <span class="badge rounded-pill bg-danger ms-1" style="font-size: 9px; padding: 2px 5px; vertical-align: middle;"><?= $count_promo; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#testimoni">
                            TESTIMONI
                            <?php if ($count_testi > 0): ?>
                                <span class="badge rounded-pill bg-secondary ms-1" style="font-size: 9px; padding: 2px 5px; vertical-align: middle;"><?= $count_testi; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#cara-rental">CARA RENTAL</a>
                    </li>
                    <li class="nav-item me-3">
                        <a class="nav-link <?= ($current_page == 'kontak.php') ? 'active' : ''; ?>" href="kontak.php">KONTAK</a>
                    </li>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="btn-nav-register dropdown-toggle d-flex align-items-center" href="#" role="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-user me-2"></i> <?= htmlspecialchars($_SESSION['nama']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userDropdown" style="border-radius: var(--radius-md);">
                                <li>
                                    <a class="dropdown-item py-2" href="<?= ($_SESSION['role_id'] == 3) ? 'customer/dashboard.php' : 'admin/dashboard.php'; ?>">
                                        <i class="fa-solid fa-gauge me-2 text-primary"></i> Dashboard
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item py-2 text-danger" href="logout.php">
                                        <i class="fa-solid fa-right-from-bracket me-2"></i> Keluar
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="btn-nav-login" href="login.php">LOGIN</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn-nav-register" href="register.php">REGISTER</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
