<?php
// admin/pengembalian.php
// Pencatatan Pengembalian & Kalkulasi Denda - Admin & Staff Access

require_once 'header.php';

// 1. PROSES SIMPAN PENGEMBALIAN
if (isset($_POST['simpan_pengembalian'])) {
    $rental_id = intval($_POST['rental_id']);
    $tgl_kembali_real = escape($_POST['tanggal_kembali_real']);
    $telat = intval($_POST['telat']);
    $total_denda = floatval($_POST['total_denda']);
    $total_bayar_real = floatval($_POST['total_bayar_real']);

    // Ambil info rental
    $rental_info = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT r.*, k.nama_kendaraan FROM rental r 
                                                              JOIN kendaraan k ON r.kendaraan_id = k.id 
                                                              WHERE r.id = $rental_id"));
    if ($rental_info) {
        $invoice = $rental_info['invoice'];
        $kendaraan_id = $rental_info['kendaraan_id'];

        mysqli_begin_transaction($koneksi);
        try {
            // A. Update tabel pengembalian
            $query_return = "UPDATE pengembalian SET 
                                tanggal_kembali_real = '$tgl_kembali_real', 
                                telat = $telat, 
                                total_denda = $total_denda, 
                                status_kembali = 'Sudah Kembali' 
                             WHERE rental_id = $rental_id";
            mysqli_query($koneksi, $query_return);

            // B. Update status rental menjadi 'Selesai'
            mysqli_query($koneksi, "UPDATE rental SET status = 'Selesai' WHERE id = $rental_id");

            // C. Kembalikan status kendaraan menjadi 'Tersedia'
            mysqli_query($koneksi, "UPDATE kendaraan SET status = 'Tersedia' WHERE id = $kendaraan_id");

            // D. Jika ada denda, update total bayar di invoice/pembayaran
            if ($total_denda > 0) {
                mysqli_query($koneksi, "UPDATE pembayaran SET total_bayar = $total_bayar_real WHERE rental_id = $rental_id");
            }

            mysqli_commit($koneksi);
            log_activity($_SESSION['user_id'], 'Process Return', "Mencatat pengembalian untuk rental $invoice (Telat: $telat hari, Denda: $total_denda)");
            $_SESSION['swal_success'] = 'Proses pengembalian mobil berhasil dicatat!';
            header("Location: rental.php");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $_SESSION['error'] = 'Terjadi kesalahan saat memproses pengembalian kendaraan.';
        }
    }
}

// 2. DUA KASUS AKSES HALAMAN:
// Kasus A: Datang dari tombol "Return" di halaman rental (ada rental_id di URL)
$rental_select = null;
if (isset($_GET['rental_id'])) {
    $rental_id = intval($_GET['rental_id']);
    $rental_select = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT r.*, c.nama as nama_customer, k.nama_kendaraan, k.plat_nomor, p.denda as denda_perhari 
                                                                FROM rental r 
                                                                JOIN customers c ON r.customer_id = c.id 
                                                                JOIN kendaraan k ON r.kendaraan_id = k.id 
                                                                JOIN pengembalian p ON r.id = p.rental_id 
                                                                WHERE r.id = $rental_id AND r.status = 'Berjalan'"));
}

// Kasus B: Membuka langsung halaman return (Tampilkan daftar mobil yang sedang disewa / berstatus 'Berjalan')
$rentals_berjalan = query("SELECT r.*, c.nama as nama_customer, k.nama_kendaraan, k.plat_nomor 
                           FROM rental r 
                           JOIN customers c ON r.customer_id = c.id 
                           JOIN kendaraan k ON r.kendaraan_id = k.id 
                           WHERE r.status = 'Berjalan' 
                           ORDER BY r.id DESC");
?>

<?php if ($rental_select): ?>
    <!-- Form Pengembalian Mobil Terpilih -->
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm p-4">
                <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                    <h5 class="font-weight-bold mb-0 text-primary"><i class="fa-solid fa-file-signature me-2"></i> Form Pengembalian Kendaraan</h5>
                    <a href="pengembalian.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a>
                </div>

                <form action="" method="POST">
                    <input type="hidden" name="rental_id" value="<?= $rental_select['id']; ?>">
                    <input type="hidden" id="tanggal_kembali_jadwal" value="<?= $rental_select['tanggal_kembali']; ?>">
                    <input type="hidden" id="denda_perhari" value="<?= $rental_select['denda_perhari']; ?>">
                    <input type="hidden" id="total_harga_awal" value="<?= $rental_select['total_harga']; ?>">

                    <div class="row g-3 mb-4 bg-light p-3 rounded mb-4" style="font-size: 14px;">
                        <div class="col-md-6">
                            <span class="text-muted d-block">No. Invoice</span>
                            <strong><?= $rental_select['invoice']; ?></strong>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted d-block">Nama Pelanggan</span>
                            <strong><?= htmlspecialchars($rental_select['nama_customer']); ?></strong>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted d-block">Unit Kendaraan</span>
                            <strong><?= htmlspecialchars($rental_select['nama_kendaraan']); ?> (<?= $rental_select['plat_nomor']; ?>)</strong>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted d-block">Tanggal Pengembalian Terjadwal</span>
                            <strong class="text-danger"><i class="fa-regular fa-calendar-xmark me-1"></i><?= date('d-m-Y', strtotime($rental_select['tanggal_kembali'])); ?></strong>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="tanggal_kembali_real" class="form-label" style="font-size: 13px; font-weight: 500;">Tanggal Dikembalikan (Riil)</label>
                            <input type="date" name="tanggal_kembali_real" id="tanggal_kembali_real" class="form-control" required value="<?= date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="telat" class="form-label" style="font-size: 13px; font-weight: 500;">Keterlambatan (Hari)</label>
                            <input type="number" name="telat" id="telat" class="form-control bg-light" readonly value="0">
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Total Denda</label>
                            <input type="text" id="total_denda_display" class="form-control bg-light text-danger font-weight-bold" readonly value="Rp 0">
                            <input type="hidden" name="total_denda" id="total_denda" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Total Tarif Sewa + Denda</label>
                            <input type="text" id="total_bayar_real_display" class="form-control bg-light text-primary font-weight-bold fs-5" readonly value="<?= rupiah($rental_select['total_harga']); ?>">
                            <input type="hidden" name="total_bayar_real" id="total_bayar_real" value="<?= $rental_select['total_harga']; ?>">
                        </div>
                    </div>

                    <div class="alert alert-info" style="font-size: 12px; border-radius: var(--radius-md);">
                        <i class="fa-solid fa-circle-info me-1"></i> Keterangan: Denda keterlambatan diset sebesar <strong><?= rupiah($rental_select['denda_perhari']); ?></strong> per hari keterlambatan.
                    </div>

                    <button type="submit" name="simpan_pengembalian" class="btn btn-primary w-100 py-3 font-weight-bold"><i class="fa-solid fa-circle-check me-2"></i> PROSES PENGEMBALIAN SELESAI</button>
                </form>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- List Kendaraan Sedang Disewa -->
    <div class="card border-0 shadow-sm p-4">
        <h5 class="font-weight-bold mb-4"><i class="fa-solid fa-key text-primary me-2"></i> Daftar Armada yang Sedang Aktif Disewa</h5>
        <div class="table-responsive">
            <table class="table datatable">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Customer</th>
                        <th>Kendaraan</th>
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Kembali (Jadwal)</th>
                        <th>Durasi</th>
                        <th>Tarif Sewa</th>
                        <th>Status</th>
                        <th class="no-print" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rentals_berjalan)): ?>
                        <?php foreach($rentals_berjalan as $rb): ?>
                            <tr>
                                <td><strong><?= $rb['invoice']; ?></strong></td>
                                <td><?= htmlspecialchars($rb['nama_customer']); ?></td>
                                <td><strong><?= htmlspecialchars($rb['nama_kendaraan']); ?></strong> (<?= $rb['plat_nomor']; ?>)</td>
                                <td><?= date('d-m-Y', strtotime($rb['tanggal_rental'])); ?></td>
                                <td><span class="text-danger"><?= date('d-m-Y', strtotime($rb['tanggal_kembali'])); ?></span></td>
                                <td><?= $rb['durasi']; ?> Hari</td>
                                <td><?= rupiah($rb['total_harga']); ?></td>
                                <td><span class="badge-status badge-berjalan"><?= $rb['status']; ?></span></td>
                                <td class="no-print">
                                    <a href="pengembalian.php?rental_id=<?= $rb['id']; ?>" class="btn btn-success btn-sm text-white font-weight-bold">
                                        <i class="fa-solid fa-rotate-left me-1"></i> Proses Return
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Tidak ada kendaraan yang sedang aktif disewa saat ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php
require_once 'footer.php';
?>
