<?php
// admin/dashboard.php
// Dashboard Admin & Staff dengan rekapitulasi data, grafik, dan tabel ringkasan

require_once 'header.php';

// 1. QUERY CARD STATISTIK
// Total Kendaraan
$total_kendaraan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kendaraan"))['total'];
// Total Customer
$total_customer = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM customers WHERE status = 'Aktif'"))['total'];
// Rental Aktif (Berjalan)
$rental_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM rental WHERE status = 'Berjalan'"))['total'];
// Rental Selesai
$rental_selesai = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM rental WHERE status = 'Selesai'"))['total'];
// Total Pendapatan Lunas
$total_pendapatan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(total_bayar) as total FROM pembayaran WHERE status_pembayaran = 'Lunas'"))['total'] ?? 0;
// Kendaraan Maintenance
$kendaraan_maintenance = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kendaraan WHERE status = 'Maintenance'"))['total'];

// 2. QUERY ALERTS / NOTIFIKASI
// Pembayaran belum lunas
$pembayaran_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pembayaran WHERE status_pembayaran = 'Belum bayar'"))['total'];
// Kendaraan Maintenance List
$list_maintenance = query("SELECT nama_kendaraan, plat_nomor FROM kendaraan WHERE status = 'Maintenance' LIMIT 3");
// Rental Aktif List
$list_rental_aktif = query("SELECT r.invoice, c.nama, k.nama_kendaraan FROM rental r 
                            JOIN customers c ON r.customer_id = c.id 
                            JOIN kendaraan k ON r.kendaraan_id = k.id 
                            WHERE r.status = 'Berjalan' LIMIT 3");

// 3. QUERY TABEL RINGKASAN (5 TERBARU)
$transaksi_terbaru = query("SELECT r.*, c.nama, k.nama_kendaraan FROM rental r 
                            JOIN customers c ON r.customer_id = c.id 
                            JOIN kendaraan k ON r.kendaraan_id = k.id 
                            ORDER BY r.id DESC LIMIT 5");

$customer_terbaru = query("SELECT * FROM customers ORDER BY id DESC LIMIT 5");
$kendaraan_terbaru = query("SELECT k.*, cat.nama_kategori FROM kendaraan k 
                             JOIN kategori cat ON k.kategori_id = cat.id 
                             ORDER BY k.id DESC LIMIT 5");

// 4. CHART DATA: STATUS KENDARAAN
$status_counts = query("SELECT status, COUNT(*) as count FROM kendaraan GROUP BY status");
$status_labels = [];
$status_data = [];
foreach($status_counts as $sc) {
    $status_labels[] = $sc['status'];
    $status_data[] = $sc['count'];
}

// CHART DATA: PENDAPATAN & RENTAL BULANAN (Riil 6 Bulan Terakhir dari Database)
$real_months = [];
$real_revenue = [];
$real_rentals = [];

for ($i = 5; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i months"));
    $bulan_name = date('M', strtotime($date)); // 'Jan', 'Feb', dll
    $year_month = date('Y-m', strtotime($date)); // '2026-07'

    $real_months[] = $bulan_name;

    // Hitung pendapatan lunas di bulan ini
    $query_rev = mysqli_fetch_assoc(mysqli_query($koneksi, "
        SELECT SUM(p.total_bayar) as total 
        FROM pembayaran p 
        JOIN rental r ON p.rental_id = r.id
        WHERE p.status_pembayaran = 'Lunas' 
        AND r.tanggal_rental LIKE '$year_month-%'
    "));
    $real_revenue[] = doubleval($query_rev['total'] ?? 0);

    // Hitung jumlah transaksi rental di bulan ini
    $query_rent = mysqli_fetch_assoc(mysqli_query($koneksi, "
        SELECT COUNT(*) as total 
        FROM rental 
        WHERE tanggal_rental LIKE '$year_month-%'
    "));
    $real_rentals[] = intval($query_rent['total'] ?? 0);
}

$bulan_list = $real_months;
$pendapatan_chart = $real_revenue;
$rental_chart = $real_rentals;
?>

<!-- Section 1: Dashboard Alerts / Notifications -->
<div class="row g-3 mb-4">
    <?php if($pembayaran_pending > 0): ?>
        <div class="col-md-4">
            <div class="alert alert-warning d-flex align-items-center mb-0 shadow-sm border-0" role="alert" style="border-radius: var(--radius-md); background: rgba(245, 158, 11, 0.1); color: var(--warning);">
                <i class="fa-solid fa-bell me-3 fs-4"></i>
                <div>
                    <h6 class="alert-heading mb-1 font-weight-bold" style="font-size: 14px;">Menunggu Pembayaran</h6>
                    <span style="font-size: 13px;">Ada <strong><?= $pembayaran_pending; ?> transaksi</strong> sewa yang belum dilunasi.</span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if(!empty($list_maintenance)): ?>
        <div class="col-md-4">
            <div class="alert alert-danger d-flex align-items-center mb-0 shadow-sm border-0" role="alert" style="border-radius: var(--radius-md); background: rgba(239, 68, 68, 0.1); color: var(--danger);">
                <i class="fa-solid fa-screwdriver-wrench me-3 fs-4"></i>
                <div>
                    <h6 class="alert-heading mb-1 font-weight-bold" style="font-size: 14px;">Maintenance Kendaraan</h6>
                    <span style="font-size: 13px;">Ada <strong><?= $kendaraan_maintenance; ?> unit mobil</strong> yang masuk bengkel perawatan.</span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if($rental_aktif > 0): ?>
        <div class="col-md-4">
            <div class="alert alert-info d-flex align-items-center mb-0 shadow-sm border-0" role="alert" style="border-radius: var(--radius-md); background: rgba(6, 182, 212, 0.1); color: var(--info);">
                <i class="fa-solid fa-car-side me-3 fs-4"></i>
                <div>
                    <h6 class="alert-heading mb-1 font-weight-bold" style="font-size: 14px;">Rental Sedang Berjalan</h6>
                    <span style="font-size: 13px;">Ada <strong><?= $rental_aktif; ?> mobil</strong> yang sedang aktif dikendarai oleh customer.</span>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Section 2: Card Statistik -->
<div class="row g-3 mb-4">
    <!-- Card 1: Total Kendaraan -->
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card dash-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Total Armada</span>
                    <h3 class="mb-0 font-weight-bold mt-1"><?= $total_kendaraan; ?></h3>
                </div>
                <div class="card-icon bg-primary-subtle text-primary"><i class="fa-solid fa-car"></i></div>
            </div>
            <a href="kendaraan.php" class="text-primary text-decoration-none mt-3 d-inline-block" style="font-size: 12px; font-weight: 600;">Lihat Detail <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    <!-- Card 2: Total Customer -->
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card dash-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Total Customer</span>
                    <h3 class="mb-0 font-weight-bold mt-1"><?= $total_customer; ?></h3>
                </div>
                <div class="card-icon bg-success-subtle text-success"><i class="fa-solid fa-users"></i></div>
            </div>
            <a href="customer.php" class="text-success text-decoration-none mt-3 d-inline-block" style="font-size: 12px; font-weight: 600;">Lihat Detail <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    <!-- Card 3: Rental Aktif -->
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card dash-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Rental Aktif</span>
                    <h3 class="mb-0 font-weight-bold mt-1"><?= $rental_aktif; ?></h3>
                </div>
                <div class="card-icon bg-info-subtle text-info"><i class="fa-solid fa-calendar-check"></i></div>
            </div>
            <a href="rental.php" class="text-info text-decoration-none mt-3 d-inline-block" style="font-size: 12px; font-weight: 600;">Lihat Detail <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    <!-- Card 4: Rental Selesai -->
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card dash-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Rental Selesai</span>
                    <h3 class="mb-0 font-weight-bold mt-1"><?= $rental_selesai; ?></h3>
                </div>
                <div class="card-icon bg-secondary-subtle text-secondary"><i class="fa-solid fa-flag-checkered"></i></div>
            </div>
            <a href="rental.php" class="text-secondary text-decoration-none mt-3 d-inline-block" style="font-size: 12px; font-weight: 600;">Lihat Detail <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    <!-- Card 5: Pendapatan -->
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card dash-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Pendapatan</span>
                    <h5 class="mb-0 font-weight-bold mt-1" style="font-size: 14px;"><?= rupiah($total_pendapatan); ?></h5>
                </div>
                <div class="card-icon bg-warning-subtle text-warning"><i class="fa-solid fa-wallet"></i></div>
            </div>
            <a href="laporan.php?type=keuangan" class="text-warning text-decoration-none mt-3 d-inline-block" style="font-size: 12px; font-weight: 600;">Lihat Detail <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
    <!-- Card 6: Maintenance -->
    <div class="col-xl-2 col-md-4 col-sm-6">
        <div class="card dash-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Maintenance</span>
                    <h3 class="mb-0 font-weight-bold mt-1"><?= $kendaraan_maintenance; ?></h3>
                </div>
                <div class="card-icon bg-danger-subtle text-danger"><i class="fa-solid fa-screwdriver-wrench"></i></div>
            </div>
            <a href="kendaraan.php" class="text-danger text-decoration-none mt-3 d-inline-block" style="font-size: 12px; font-weight: 600;">Lihat Detail <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
    </div>
</div>

<!-- Section 3: Grafik Visualisasi (Chart.js) -->
<div class="row g-4 mb-4">
    <!-- Chart 1: Pendapatan Bulanan -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm p-4">
            <h5 class="card-title font-weight-bold mb-4">Tren Pendapatan Bulanan (6 Bulan Terakhir)</h5>
            <div style="height: 300px; position: relative;">
                <canvas id="chartPendapatan"></canvas>
            </div>
        </div>
    </div>

    <!-- Chart 2: Status Kendaraan & Rental Bulanan -->
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm p-4 h-100">
            <h5 class="card-title font-weight-bold mb-4">Status Armada</h5>
            <div style="height: 220px; position: relative;" class="d-flex align-items-center justify-content-center">
                <canvas id="chartStatusMobil"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card border-0 shadow-sm p-4 h-100">
            <h5 class="card-title font-weight-bold mb-4">Jumlah Rental Bulanan</h5>
            <div style="height: 220px; position: relative;">
                <canvas id="chartRentalBulan"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Section 4: Tabel Ringkasan (Recent Data) -->
<div class="row g-4 mb-4">
    <!-- Transaksi Terbaru -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title font-weight-bold mb-0">Transaksi Rental Terbaru</h5>
                <a href="rental.php" class="btn btn-primary btn-sm rounded-pill px-3">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th>Mobil</th>
                            <th>Durasi</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($transaksi_terbaru)): ?>
                            <?php foreach($transaksi_terbaru as $tx): ?>
                                <tr>
                                    <td><strong class="text-primary"><?= $tx['invoice']; ?></strong></td>
                                    <td><?= htmlspecialchars($tx['nama']); ?></td>
                                    <td><?= htmlspecialchars($tx['nama_kendaraan']); ?></td>
                                    <td><?= $tx['durasi']; ?> Hari</td>
                                    <td><?= rupiah($tx['total_harga']); ?></td>
                                    <td>
                                        <span class="badge-status badge-<?= strtolower($tx['status']); ?>"><?= $tx['status']; ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">Belum ada transaksi.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Customer Baru -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title font-weight-bold mb-0">Customer Terdaftar Baru</h5>
                <a href="customer.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">Lihat Semua</a>
            </div>
            <div class="list-group list-group-flush" style="font-size: 13px;">
                <?php if(!empty($customer_terbaru)): ?>
                    <?php foreach($customer_terbaru as $ct): ?>
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 font-weight-bold" style="width: 38px; height: 38px; font-size: 14px;">
                                    <?= strtoupper(substr($ct['nama'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h6 class="mb-0 font-weight-bold" style="font-size: 13px;"><?= htmlspecialchars($ct['nama']); ?></h6>
                                    <span class="text-muted" style="font-size: 11px;"><i class="fa-solid fa-phone me-1"></i><?= $ct['hp']; ?></span>
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 10px; font-weight: 600;">Customer</span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center py-3">Belum ada customer terdaftar.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Section 5: Kendaraan Baru -->
<div class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title font-weight-bold mb-0">Unit Kendaraan Terbaru</h5>
                <a href="kendaraan.php" class="btn btn-primary btn-sm rounded-pill px-3">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mobil</th>
                            <th>Kategori</th>
                            <th>Tahun</th>
                            <th>Plat Nomor</th>
                            <th>Transmisi</th>
                            <th>Bahan Bakar</th>
                            <th>Tarif / Hari</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($kendaraan_terbaru)): ?>
                            <?php foreach($kendaraan_terbaru as $kb): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="fa-solid fa-car text-primary me-3 fs-5"></i>
                                            <div>
                                                <h6 class="mb-0 font-weight-bold" style="font-size: 14px;"><?= htmlspecialchars($kb['nama_kendaraan']); ?></h6>
                                                <small class="text-muted" style="font-size: 11px;"><?= $kb['merk']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($kb['nama_kategori']); ?></td>
                                    <td><?= $kb['tahun']; ?></td>
                                    <td><strong><?= $kb['plat_nomor']; ?></strong></td>
                                    <td><?= $kb['transmisi']; ?></td>
                                    <td><?= $kb['bahan_bakar']; ?></td>
                                    <td><strong class="text-primary"><?= rupiah($kb['harga']); ?></strong></td>
                                    <td>
                                        <span class="badge-status badge-<?= strtolower($kb['status']); ?>"><?= $kb['status']; ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">Belum ada unit mobil ditambahkan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js render scripts -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // 1. Chart Pendapatan
        const ctxPendapatan = document.getElementById('chartPendapatan').getContext('2d');
        new Chart(ctxPendapatan, {
            type: 'line',
            data: {
                labels: <?= json_encode($bulan_list); ?>,
                datasets: [{
                    label: 'Pendapatan (Rupiah)',
                    data: <?= json_encode($pendapatan_chart); ?>,
                    borderColor: '#2563EB',
                    backgroundColor: 'rgba(37, 99, 235, 0.05)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // 2. Chart Status Mobil (Doughnut)
        const ctxStatus = document.getElementById('chartStatusMobil').getContext('2d');
        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($status_labels); ?>,
                datasets: [{
                    data: <?= json_encode($status_data); ?>,
                    backgroundColor: [
                        '#10B981', // Tersedia (Green)
                        '#2563EB', // Disewa (Blue)
                        '#F59E0B', // Maintenance (Orange)
                        '#EF4444'  // Nonaktif (Red)
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    }
                }
            }
        });

        // 3. Chart Rental Bulanan
        const ctxRental = document.getElementById('chartRentalBulan').getContext('2d');
        new Chart(ctxRental, {
            type: 'bar',
            data: {
                labels: <?= json_encode($bulan_list); ?>,
                datasets: [{
                    label: 'Transaksi',
                    data: <?= json_encode($rental_chart); ?>,
                    backgroundColor: '#10B981',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    });
</script>

<?php
require_once 'footer.php';
?>
