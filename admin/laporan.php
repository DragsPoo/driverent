<?php
// admin/laporan.php
// Laporan Keuangan dan Kendaraan - Admin & Staff Access

require_once 'header.php';

$type = isset($_GET['type']) ? escape($_GET['type']) : 'keuangan';

// Check if date filter is active. Defaults to false on first load (GET) to show all data.
$filter_aktif = ($_SERVER['REQUEST_METHOD'] === 'POST');

$tgl_awal = isset($_POST['tanggal_awal']) ? escape($_POST['tanggal_awal']) : date('Y-m-01');
$tgl_akhir = isset($_POST['tanggal_akhir']) ? escape($_POST['tanggal_akhir']) : date('Y-m-t');
$status_rental = isset($_POST['status_rental']) ? escape($_POST['status_rental']) : '';
$status_bayar = isset($_POST['status_bayar']) ? escape($_POST['status_bayar']) : '';

// Inisialisasi data laporan kosong
$report_data = [];
$total_sum = 0;

if ($type == 'keuangan') {
    // 1. LAPORAN KEUANGAN
    $where_clauses = [];
    
    if ($filter_aktif) {
        $where_clauses[] = "r.tanggal_rental BETWEEN '$tgl_awal' AND '$tgl_akhir'";
        
        if ($status_rental !== '') {
            $where_clauses[] = "r.status = '$status_rental'";
        }
        
        if ($status_bayar !== '') {
            if ($status_bayar === 'Belum bayar') {
                $where_clauses[] = "(p.status_pembayaran = 'Belum bayar' OR p.status_pembayaran IS NULL)";
            } else {
                $where_clauses[] = "p.status_pembayaran = '$status_bayar'";
            }
        }
    }
    
    $sql = "SELECT r.*, c.nama as nama_customer, k.nama_kendaraan, k.plat_nomor, p.status_pembayaran as status_bayar 
            FROM rental r 
            JOIN customers c ON r.customer_id = c.id 
            JOIN kendaraan k ON r.kendaraan_id = k.id 
            LEFT JOIN pembayaran p ON r.id = p.rental_id";
            
    if (!empty($where_clauses)) {
        $sql .= " WHERE " . implode(" AND ", $where_clauses);
    }
    
    $sql .= " ORDER BY r.id DESC";
    $report_data = query($sql);
    
    foreach($report_data as $row) {
        $total_sum += $row['total_harga'];
    }

    // Hitung statistik untuk card keuangan
    if ($filter_aktif) {
        $q_income = mysqli_fetch_assoc(mysqli_query($koneksi, "
            SELECT SUM(total_bayar) as total 
            FROM pembayaran 
            WHERE status_pembayaran = 'Lunas' 
              AND DATE(tanggal_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        "));
        $q_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "
            SELECT COUNT(*) as total 
            FROM rental 
            WHERE status = 'Berjalan' 
              AND tanggal_rental BETWEEN '$tgl_awal' AND '$tgl_akhir'
        "));
        $q_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "
            SELECT COUNT(*) as total 
            FROM rental 
            WHERE status = 'Booking' 
              AND tanggal_rental BETWEEN '$tgl_awal' AND '$tgl_akhir'
        "));
    } else {
        $q_income = mysqli_fetch_assoc(mysqli_query($koneksi, "
            SELECT SUM(total_bayar) as total 
            FROM pembayaran 
            WHERE status_pembayaran = 'Lunas'
        "));
        $q_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "
            SELECT COUNT(*) as total 
            FROM rental 
            WHERE status = 'Berjalan'
        "));
        $q_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "
            SELECT COUNT(*) as total 
            FROM rental 
            WHERE status = 'Booking'
        "));
    }
    $stat_pendapatan = $q_income['total'] ?? 0;
    $stat_aktif = $q_aktif['total'] ?? 0;
    $stat_pending = $q_pending['total'] ?? 0;

} else if ($type == 'kendaraan') {
    // 2. LAPORAN KENDARAAN (Status armada terupdate)
    $sql = "SELECT k.*, cat.nama_kategori, 
            (SELECT COUNT(*) FROM rental WHERE kendaraan_id = k.id) as total_sewa 
            FROM kendaraan k 
            JOIN kategori cat ON k.kategori_id = cat.id 
            ORDER BY k.status ASC, k.nama_kendaraan ASC";
    $report_data = query($sql);
}
?>

<style>
    .filter-header[aria-expanded="false"] #filter-chevron {
        transform: rotate(-180deg);
    }
    #filter-chevron {
        transition: transform 0.3s ease;
    }
</style>

<!-- Cards Statistik (Hanya untuk Laporan Keuangan) -->
<?php if ($type == 'keuangan'): ?>
    <div class="row g-3 mb-4 no-print">
        <!-- Card 1: Total Pendapatan Lunas -->
        <div class="col-md-4">
            <div class="card border-0 text-white shadow-sm p-3 h-100" style="background: #10b981; border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span style="font-size: 11px; font-weight: 600; text-transform: uppercase; opacity: 0.85;">Total Pendapatan (Lunas)</span>
                        <h3 class="mb-0 font-weight-bold mt-1 text-white" style="font-size: 24px; font-family: 'Poppins', sans-serif;"><?= rupiah($stat_pendapatan); ?></h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; background: rgba(255, 255, 255, 0.2);">
                        <i class="fa-solid fa-money-bill-trend-up fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 2: Rental Aktif -->
        <div class="col-md-4">
            <div class="card border-0 text-white shadow-sm p-3 h-100" style="background: #2563eb; border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span style="font-size: 11px; font-weight: 600; text-transform: uppercase; opacity: 0.85;">Rental Aktif (Jalan)</span>
                        <h3 class="mb-0 font-weight-bold mt-1 text-white" style="font-size: 24px; font-family: 'Poppins', sans-serif;"><?= $stat_aktif; ?> Transaksi</h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; background: rgba(255, 255, 255, 0.2);">
                        <i class="fa-solid fa-car fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 3: Booking Baru -->
        <div class="col-md-4">
            <div class="card border-0 text-white shadow-sm p-3 h-100" style="background: #d97706; border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span style="font-size: 11px; font-weight: 600; text-transform: uppercase; opacity: 0.85;">Booking Baru (Pending)</span>
                        <h3 class="mb-0 font-weight-bold mt-1 text-white" style="font-size: 24px; font-family: 'Poppins', sans-serif;"><?= $stat_pending; ?> Transaksi</h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; background: rgba(255, 255, 255, 0.2);">
                        <i class="fa-solid fa-calendar-check fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Filter Form (Sembunyikan saat cetak) -->
<?php if ($type == 'keuangan'): ?>
    <div class="card border-0 shadow-sm p-4 mb-4 no-print">
        <div class="d-flex justify-content-between align-items-center filter-header" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#collapseFilter" aria-expanded="true">
            <h6 class="font-weight-bold mb-0"><i class="fa-solid fa-filter text-primary me-2"></i> Filter Pencarian Laporan</h6>
            <i class="fa-solid fa-chevron-down text-muted" id="filter-chevron"></i>
        </div>
        <div class="collapse show" id="collapseFilter">
            <form action="" method="POST" class="row g-3 align-items-end mt-2">
                <div class="col-md-3 col-sm-6">
                    <label for="tanggal_awal" class="form-label" style="font-size: 13px; font-weight: 500;">Tanggal Awal</label>
                    <input type="date" name="tanggal_awal" id="tanggal_awal" class="form-control" value="<?= $tgl_awal; ?>" required>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label for="tanggal_akhir" class="form-label" style="font-size: 13px; font-weight: 500;">Tanggal Akhir</label>
                    <input type="date" name="tanggal_akhir" id="tanggal_akhir" class="form-control" value="<?= $tgl_akhir; ?>" required>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label for="status_rental" class="form-label" style="font-size: 13px; font-weight: 500;">Status Rental</label>
                    <select name="status_rental" id="status_rental" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="Booking" <?= ($status_rental == 'Booking') ? 'selected' : ''; ?>>Booking</option>
                        <option value="Diproses" <?= ($status_rental == 'Diproses') ? 'selected' : ''; ?>>Diproses</option>
                        <option value="Berjalan" <?= ($status_rental == 'Berjalan') ? 'selected' : ''; ?>>Berjalan</option>
                        <option value="Selesai" <?= ($status_rental == 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                        <option value="Batal" <?= ($status_rental == 'Batal') ? 'selected' : ''; ?>>Batal</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label for="status_bayar" class="form-label" style="font-size: 13px; font-weight: 500;">Status Bayar</label>
                    <select name="status_bayar" id="status_bayar" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="Belum bayar" <?= ($status_bayar == 'Belum bayar') ? 'selected' : ''; ?>>Belum Bayar</option>
                        <option value="DP" <?= ($status_bayar == 'DP') ? 'selected' : ''; ?>>DP</option>
                        <option value="Lunas" <?= ($status_bayar == 'Lunas') ? 'selected' : ''; ?>>Lunas</option>
                        <option value="Dikembalikan" <?= ($status_bayar == 'Dikembalikan') ? 'selected' : ''; ?>>Dikembalikan</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="fa-solid fa-magnifying-glass me-2"></i> Cari</button>
                    <button type="button" onclick="window.print()" class="btn btn-outline-secondary" title="Cetak Laporan"><i class="fa-solid fa-print"></i></button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="text-end mb-4 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="fa-solid fa-print me-2"></i> Cetak Laporan</button>
    </div>
<?php endif; ?>

<!-- PRINT ONLY HEADER (Sembunyikan di layar, tampilkan saat print) -->
<div class="d-none d-print-block text-center mb-5">
    <h3 class="mb-1 font-weight-bold">DriveRent - Sistem Informasi Rental Kendaraan</h3>
    <p class="text-muted mb-0">Jl. Jenderal Sudirman No. 123, Pekanbaru | Telp: 0812-3456-7890</p>
    <hr style="border: 2px solid black;" class="mt-3 mb-4">
    <h4 class="font-weight-bold">
        <?php 
            if($type == 'keuangan') echo 'LAPORAN TRANSAKSI KEUANGAN KENDARAAN';
            else echo 'LAPORAN DATA STATUS KENDARAAN';
        ?>
    </h4>
    <?php if($type != 'kendaraan'): ?>
        <?php if($filter_aktif): ?>
            <p>Periode: <strong><?= date('d M Y', strtotime($tgl_awal)); ?></strong> s.d. <strong><?= date('d M Y', strtotime($tgl_akhir)); ?></strong></p>
        <?php else: ?>
            <p>Periode: <strong>Semua Periode (Seluruh Waktu)</strong></p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Tampilan Laporan -->
<div class="card border-0 shadow-sm p-4">
    <!-- 1. Tabel Laporan Keuangan -->
    <?php if($type == 'keuangan'): ?>
        <h5 class="font-weight-bold mb-4 no-print text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i> Laporan Keuangan <?= $filter_aktif ? 'Periode: ' . date('d M Y', strtotime($tgl_awal)) . ' s.d. ' . date('d M Y', strtotime($tgl_akhir)) : '(Semua Periode)'; ?></h5>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. Invoice</th>
                        <th>Customer</th>
                        <th>Mobil</th>
                        <th>Tgl Rental</th>
                        <th>Tgl Kembali</th>
                        <th>Durasi</th>
                        <th>Total Harga</th>
                        <th>Status Rental</th>
                        <th>Status Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($report_data)): ?>
                        <?php foreach($report_data as $idx => $row): ?>
                            <tr>
                                <td><?= $idx + 1; ?></td>
                                <td><strong><?= $row['invoice']; ?></strong></td>
                                <td><?= htmlspecialchars($row['nama_customer']); ?></td>
                                <td><?= htmlspecialchars($row['nama_kendaraan']); ?> (<?= $row['plat_nomor']; ?>)</td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal_rental'])); ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal_kembali'])); ?></td>
                                <td><?= $row['durasi']; ?> Hari</td>
                                <td><strong><?= rupiah($row['total_harga']); ?></strong></td>
                                <td><span class="badge-status badge-<?= strtolower($row['status']); ?>"><?= $row['status']; ?></span></td>
                                <td>
                                    <?php 
                                    $status_bayar_val = $row['status_bayar'] ?? 'Belum bayar';
                                    if ($status_bayar_val == 'Lunas'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success px-3 py-2" style="border-radius: 50px; font-size: 11px;">Lunas</span>
                                    <?php elseif ($status_bayar_val == 'DP'): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning px-3 py-2" style="border-radius: 50px; font-size: 11px;">DP</span>
                                    <?php elseif ($status_bayar_val == 'Dikembalikan'): ?>
                                        <span class="badge bg-info-subtle text-info border border-info px-3 py-2" style="border-radius: 50px; font-size: 11px;">Dikembalikan</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-2" style="border-radius: 50px; font-size: 11px;">Belum Bayar</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold" style="font-size: 15px;">
                            <td colspan="7" class="text-end">TOTAL OMSET TRANSAKSI:</td>
                            <td colspan="3" class="text-primary"><?= rupiah($total_sum); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Tidak ada data transaksi keuangan pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <!-- 2. Tabel Laporan Kendaraan -->
    <?php else: ?>
        <h5 class="font-weight-bold mb-4 no-print text-info"><i class="fa-solid fa-car me-2"></i> Laporan Status Real-time Kendaraan</h5>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Kendaraan</th>
                        <th>Merk</th>
                        <th>Kategori</th>
                        <th>Plat Nomor</th>
                        <th>Transmisi</th>
                        <th>Harga / Hari</th>
                        <th>Total Disewa</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($report_data as $idx => $row): ?>
                        <tr>
                            <td><?= $idx + 1; ?></td>
                            <td><strong><?= htmlspecialchars($row['nama_kendaraan']); ?></strong></td>
                            <td><?= htmlspecialchars($row['merk']); ?></td>
                            <td><?= htmlspecialchars($row['nama_kategori']); ?></td>
                            <td><span class="font-monospace text-uppercase"><?= $row['plat_nomor']; ?></span></td>
                            <td><?= $row['transmisi']; ?></td>
                            <td><?= rupiah($row['harga']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?= $row['total_sewa']; ?> Kali</span></td>
                            <td><span class="badge-status badge-<?= strtolower($row['status']); ?>"><?= $row['status']; ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- SIGNATURE FOR PRINT ONLY (Sembunyikan di layar, tampilkan saat print) -->
<div class="d-none d-print-block mt-5 pt-4">
    <div class="row">
        <div class="col-8"></div>
        <div class="col-4 text-center">
            <p>Pekanbaru, <?= date('d M Y'); ?></p>
            <p class="mb-5 pb-5">Mengetahui, <br><strong>Manager DriveRent</strong></p>
            <hr style="border: 0.5px solid black; width: 180px;" class="mx-auto mt-5">
            <p class="fw-bold"><?= htmlspecialchars($_SESSION['nama']); ?></p>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
