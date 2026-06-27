<?php
// admin/laporan.php
// Laporan Rental, Pendapatan, dan Kendaraan - Admin & Staff Access

require_once 'header.php';

$type = isset($_GET['type']) ? escape($_GET['type']) : 'rental';
$tgl_awal = isset($_POST['tanggal_awal']) ? escape($_POST['tanggal_awal']) : date('Y-m-01');
$tgl_akhir = isset($_POST['tanggal_akhir']) ? escape($_POST['tanggal_akhir']) : date('Y-m-t');

// Inisialisasi data laporan kosong
$report_data = [];
$total_sum = 0;

if ($type == 'rental') {
    // 1. LAPORAN RENTAL
    $sql = "SELECT r.*, c.nama as nama_customer, k.nama_kendaraan, k.plat_nomor 
            FROM rental r 
            JOIN customers c ON r.customer_id = c.id 
            JOIN kendaraan k ON r.kendaraan_id = k.id 
            WHERE r.tanggal_rental BETWEEN '$tgl_awal' AND '$tgl_akhir' 
            ORDER BY r.id DESC";
    $report_data = query($sql);
    
    foreach($report_data as $row) {
        $total_sum += $row['total_harga'];
    }
} else if ($type == 'pendapatan') {
    // 2. LAPORAN PENDAPATAN
    $sql = "SELECT p.*, c.nama as nama_customer, r.tanggal_rental, r.tanggal_kembali 
            FROM pembayaran p 
            JOIN customers c ON p.customer_id = c.id 
            JOIN rental r ON p.rental_id = r.id 
            WHERE p.status_pembayaran = 'Lunas' 
              AND DATE(p.tanggal_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir' 
            ORDER BY p.tanggal_bayar DESC";
    $report_data = query($sql);
    
    foreach($report_data as $row) {
        $total_sum += $row['total_bayar'];
    }
} else if ($type == 'kendaraan') {
    // 3. LAPORAN KENDARAAN (Status armada terupdate)
    $sql = "SELECT k.*, cat.nama_kategori, 
            (SELECT COUNT(*) FROM rental WHERE kendaraan_id = k.id) as total_sewa 
            FROM kendaraan k 
            JOIN kategori cat ON k.kategori_id = cat.id 
            ORDER BY k.status ASC, k.nama_kendaraan ASC";
    $report_data = query($sql);
}
?>

<!-- Filter Form (Sembunyikan saat cetak) -->
<?php if ($type != 'kendaraan'): ?>
    <div class="card border-0 shadow-sm p-4 mb-4 no-print">
        <h6 class="font-weight-bold mb-3"><i class="fa-solid fa-filter text-primary me-2"></i> Filter Periode Laporan</h6>
        <form action="" method="POST" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="tanggal_awal" class="form-label" style="font-size: 13px; font-weight: 500;">Tanggal Awal</label>
                <input type="date" name="tanggal_awal" id="tanggal_awal" class="form-control" value="<?= $tgl_awal; ?>" required>
            </div>
            <div class="col-md-4">
                <label for="tanggal_akhir" class="form-label" style="font-size: 13px; font-weight: 500;">Tanggal Akhir</label>
                <input type="date" name="tanggal_akhir" id="tanggal_akhir" class="form-control" value="<?= $tgl_akhir; ?>" required>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="fa-solid fa-magnifying-glass me-2"></i> TAMPILKAN</button>
                <button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="fa-solid fa-print"></i> Cetak</button>
            </div>
        </form>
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
            if($type == 'rental') echo 'LAPORAN TRANSAKSI RENTAL KENDARAAN';
            else if($type == 'pendapatan') echo 'LAPORAN REKAPITULASI PENDAPATAN';
            else echo 'LAPORAN DATA STATUS KENDARAAN';
        ?>
    </h4>
    <?php if($type != 'kendaraan'): ?>
        <p>Periode: <strong><?= date('d M Y', strtotime($tgl_awal)); ?></strong> s.d. <strong><?= date('d M Y', strtotime($tgl_akhir)); ?></strong></p>
    <?php endif; ?>
</div>

<!-- Tampilan Laporan -->
<div class="card border-0 shadow-sm p-4">
    <!-- 1. Tabel Laporan Rental -->
    <?php if($type == 'rental'): ?>
        <h5 class="font-weight-bold mb-4 no-print text-primary"><i class="fa-solid fa-file-lines me-2"></i> Laporan Rental Periode: <?= date('d M Y', strtotime($tgl_awal)); ?> s.d. <?= date('d M Y', strtotime($tgl_akhir)); ?></h5>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. Invoice</th>
                        <th>Customer</th>
                        <th>Mobil</th>
                        <th>Tanggal Rental</th>
                        <th>Tanggal Kembali</th>
                        <th>Durasi</th>
                        <th>Total Harga</th>
                        <th>Status</th>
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
                                <td><?= rupiah($row['total_harga']); ?></td>
                                <td><span class="badge-status badge-<?= strtolower($row['status']); ?>"><?= $row['status']; ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold" style="font-size: 15px;">
                            <td colspan="7" class="text-end">TOTAL PENDAPATAN KOTOR:</td>
                            <td colspan="2" class="text-primary"><?= rupiah($total_sum); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Tidak ada data transaksi rental pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <!-- 2. Tabel Laporan Pendapatan -->
    <?php elseif($type == 'pendapatan'): ?>
        <h5 class="font-weight-bold mb-4 no-print text-success"><i class="fa-solid fa-money-bill-wave me-2"></i> Laporan Pendapatan Bersih Periode: <?= date('d M Y', strtotime($tgl_awal)); ?> s.d. <?= date('d M Y', strtotime($tgl_akhir)); ?></h5>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Invoice</th>
                        <th>Customer</th>
                        <th>Tgl Bayar</th>
                        <th>Metode</th>
                        <th>Total Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($report_data)): ?>
                        <?php foreach($report_data as $idx => $row): ?>
                            <tr>
                                <td><?= $idx + 1; ?></td>
                                <td><strong><?= $row['invoice']; ?></strong></td>
                                <td><?= htmlspecialchars($row['nama_customer']); ?></td>
                                <td><?= date('d-m-Y H:i', strtotime($row['tanggal_bayar'])); ?> WIB</td>
                                <td><span class="badge bg-secondary"><?= $row['metode_pembayaran']; ?></span></td>
                                <td><strong class="text-success"><?= rupiah($row['total_bayar']); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold" style="font-size: 15px;">
                            <td colspan="5" class="text-end">TOTAL REVISI PENDAPATAN BERSIH:</td>
                            <td class="text-success"><?= rupiah($total_sum); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada pendapatan terverifikasi (Lunas) pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <!-- 3. Tabel Laporan Kendaraan -->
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
