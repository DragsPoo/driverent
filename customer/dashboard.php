<?php
// customer/dashboard.php
// Dashboard utama untuk Customer / Member

require_once 'header.php';

// 1. QUERY CARD STATISTIK
// Rental Aktif (Booking, Diproses, Berjalan)
$aktif_query = "SELECT COUNT(*) as total FROM rental WHERE customer_id = $customer_id AND status IN ('Booking', 'Diproses', 'Berjalan')";
$rental_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, $aktif_query))['total'];

// Riwayat Rental (Selesai, Batal)
$riwayat_query = "SELECT COUNT(*) as total FROM rental WHERE customer_id = $customer_id AND status IN ('Selesai', 'Batal')";
$riwayat_rental = mysqli_fetch_assoc(mysqli_query($koneksi, $riwayat_query))['total'];

// Total Pengeluaran Lunas
$bayar_query = "SELECT SUM(total_bayar) as total FROM pembayaran WHERE customer_id = $customer_id AND status_pembayaran = 'Lunas'";
$total_pengeluaran = mysqli_fetch_assoc(mysqli_query($koneksi, $bayar_query))['total'] ?? 0;

// 2. AMBIL 5 TRANSAKSI RENTAL AKTIF TERBARU
$aktif_rentals = query("SELECT r.*, k.nama_kendaraan, k.plat_nomor, p.status_pembayaran 
                        FROM rental r 
                        JOIN kendaraan k ON r.kendaraan_id = k.id 
                        JOIN pembayaran p ON r.id = p.rental_id
                        WHERE r.customer_id = $customer_id AND r.status IN ('Booking', 'Diproses', 'Berjalan')
                        ORDER BY r.id DESC LIMIT 5");
?>

<!-- Welcome Banner -->
<div class="card border-0 bg-primary text-white p-4 mb-4 shadow-sm" style="border-radius: var(--radius-lg);">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h4 class="font-weight-bold mb-2">Halo, <?= htmlspecialchars($user_name); ?>!</h4>
            <p class="mb-0 text-white-50">Selamat datang kembali di DriveRent. Jelajahi katalog armada mobil kami dan lakukan sewa mobil dengan mudah.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="../mobil.php" class="btn btn-light text-primary font-weight-bold px-4 py-2" style="border-radius: var(--radius-md);"><i class="fa-solid fa-car me-2"></i> RENTAL MOBIL SEKARANG</a>
        </div>
    </div>
</div>

<!-- Statistik Cards -->
<div class="row g-3 mb-4">
    <!-- Card 1: Rental Aktif -->
    <div class="col-md-4">
        <div class="card dash-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted d-block" style="font-size: 13px; font-weight: 500;">Rental Aktif Anda</span>
                    <h3 class="mb-0 font-weight-bold mt-1 text-primary"><?= $rental_aktif; ?></h3>
                </div>
                <div class="card-icon bg-primary-subtle text-primary"><i class="fa-solid fa-calendar-days"></i></div>
            </div>
            <a href="rental_saya.php" class="text-primary text-decoration-none mt-3 d-inline-block" style="font-size: 12px; font-weight: 600;">Lihat Detail <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    <!-- Card 2: Riwayat Rental -->
    <div class="col-md-4">
        <div class="card dash-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted d-block" style="font-size: 13px; font-weight: 500;">Riwayat Selesai</span>
                    <h3 class="mb-0 font-weight-bold mt-1 text-success"><?= $riwayat_rental; ?></h3>
                </div>
                <div class="card-icon bg-success-subtle text-success"><i class="fa-solid fa-clock-rotate-left"></i></div>
            </div>
            <a href="riwayat.php" class="text-success text-decoration-none mt-3 d-inline-block" style="font-size: 12px; font-weight: 600;">Lihat Detail <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    <!-- Card 3: Total Pengeluaran -->
    <div class="col-md-4">
        <div class="card dash-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted d-block" style="font-size: 13px; font-weight: 500;">Total Transaksi Lunas</span>
                    <h4 class="mb-0 font-weight-bold mt-1 text-warning"><?= rupiah($total_pengeluaran); ?></h4>
                </div>
                <div class="card-icon bg-warning-subtle text-warning"><i class="fa-solid fa-wallet"></i></div>
            </div>
            <a href="riwayat.php" class="text-warning text-decoration-none mt-3 d-inline-block" style="font-size: 12px; font-weight: 600;">Lihat Transaksi <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
</div>

<!-- Daftar Rental Aktif -->
<div class="card border-0 shadow-sm p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="font-weight-bold mb-0">Status Rental Aktif Terbaru</h5>
        <a href="rental_saya.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">Lihat Semua</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Mobil</th>
                    <th>Mulai Rental</th>
                    <th>Jadwal Kembali</th>
                    <th>Total Biaya</th>
                    <th>Pembayaran</th>
                    <th>Status Rental</th>
                </tr>
            </thead>
            <tbody>
                <?php if(!empty($aktif_rentals)): ?>
                    <?php foreach($aktif_rentals as $ar): ?>
                        <tr>
                            <td><strong class="text-primary"><?= $ar['invoice']; ?></strong></td>
                            <td><strong><?= htmlspecialchars($ar['nama_kendaraan']); ?></strong> (<?= $ar['plat_nomor']; ?>)</td>
                            <td><?= date('d-m-Y', strtotime($ar['tanggal_rental'])); ?></td>
                            <td><?= date('d-m-Y', strtotime($ar['tanggal_kembali'])); ?></td>
                            <td><?= rupiah($ar['total_harga']); ?></td>
                            <td>
                                <?php if($ar['status_pembayaran'] == 'Lunas'): ?>
                                    <span class="badge bg-success-subtle text-success">Lunas</span>
                                <?php elseif($ar['status_pembayaran'] == 'DP'): ?>
                                    <span class="badge bg-warning-subtle text-warning">DP</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger">Belum Lunas</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge-status badge-<?= strtolower($ar['status']); ?>"><?= $ar['status']; ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Tidak ada pemesanan rental aktif saat ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once 'footer.php';
?>
