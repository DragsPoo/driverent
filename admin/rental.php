<?php
// admin/rental.php
// Transaksi Rental - Admin & Staff Access

require_once '../config/koneksi.php';

// 1. UPDATE STATUS RENTAL
if (isset($_POST['update_status'])) {
    $rental_id = intval($_POST['rental_id']);
    $status_baru = escape($_POST['status']);
    
    // Ambil data rental saat ini
    $rental_curr = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT r.*, k.nama_kendaraan FROM rental r 
                                                              JOIN kendaraan k ON r.kendaraan_id = k.id 
                                                              WHERE r.id = $rental_id"));
    
    if ($rental_curr) {
        $invoice = $rental_curr['invoice'];
        $kendaraan_id = $rental_curr['kendaraan_id'];
        $status_lama = $rental_curr['status'];

        mysqli_begin_transaction($koneksi);
        try {
            // Update status rental
            mysqli_query($koneksi, "UPDATE rental SET status = '$status_baru' WHERE id = $rental_id");

            // Sinkronisasi status kendaraan berdasarkan alur
            if ($status_baru == 'Selesai' || $status_baru == 'Batal') {
                // Mobil kembali tersedia
                mysqli_query($koneksi, "UPDATE kendaraan SET status = 'Tersedia' WHERE id = $kendaraan_id");
                
                if ($status_baru == 'Selesai') {
                    // Update status pengembalian ke Sudah Kembali
                    mysqli_query($koneksi, "UPDATE pengembalian SET status_kembali = 'Sudah Kembali', tanggal_kembali_real = '" . date('Y-m-d') . "' WHERE rental_id = $rental_id");
                }
            } else {
                // Mobil disewa
                mysqli_query($koneksi, "UPDATE kendaraan SET status = 'Disewa' WHERE id = $kendaraan_id");
                
                // Reset pengembalian ke Belum Kembali jika status rental dikembalikan ke berjalan/proses/booking
                mysqli_query($koneksi, "UPDATE pengembalian SET status_kembali = 'Belum Kembali', tanggal_kembali_real = NULL, telat = 0, total_denda = 0 WHERE rental_id = $rental_id");
            }

            mysqli_commit($koneksi);
            log_activity($_SESSION['user_id'], 'Update Rental Status', "Mengubah status rental $invoice dari $status_lama ke $status_baru");
            $_SESSION['swal_success'] = 'Status transaksi sewa berhasil diperbarui!';
            header("Location: rental.php");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $_SESSION['error'] = 'Gagal memperbarui status transaksi.';
        }
    }
}

// 2. AMBIL SEMUA DATA RENTAL
$rentals = query("SELECT r.*, c.nama as nama_customer, k.nama_kendaraan, k.plat_nomor 
                  FROM rental r 
                  JOIN customers c ON r.customer_id = c.id 
                  JOIN kendaraan k ON r.kendaraan_id = k.id 
                  ORDER BY r.id DESC");

// Sekarang kita sertakan header.php untuk merender HTML & Navigasi
require_once 'header.php';
?>

<div class="card border-0 shadow-sm p-4">
    <div class="table-responsive">
        <table class="table datatable">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Kendaraan</th>
                    <th>Tgl Sewa</th>
                    <th>Tgl Kembali</th>
                    <th>Durasi</th>
                    <th>Total Tarif</th>
                    <th>Status</th>
                    <th class="no-print" style="width: 200px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rentals as $r): ?>
                    <tr>
                        <td>
                            <a href="invoice.php?invoice=<?= $r['invoice']; ?>" target="_blank" class="text-primary font-weight-bold text-decoration-none">
                                <?= $r['invoice']; ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($r['nama_customer']); ?></td>
                        <td>
                            <strong><?= htmlspecialchars($r['nama_kendaraan']); ?></strong>
                            <div class="text-muted font-monospace" style="font-size: 11px;"><?= $r['plat_nomor']; ?></div>
                        </td>
                        <td><?= date('d-m-Y', strtotime($r['tanggal_rental'])); ?></td>
                        <td><?= date('d-m-Y', strtotime($r['tanggal_kembali'])); ?></td>
                        <td><?= $r['durasi']; ?> Hari</td>
                        <td><strong><?= rupiah($r['total_harga']); ?></strong></td>
                        <td>
                            <span class="badge-status badge-<?= strtolower($r['status']); ?>"><?= $r['status']; ?></span>
                        </td>
                        <td class="no-print">
                            <!-- Tombol Detail/Invoice -->
                            <a href="invoice.php?invoice=<?= $r['invoice']; ?>" target="_blank" class="btn btn-sm btn-info text-white" title="Cetak Invoice"><i class="fa-solid fa-print"></i></a>
                            
                            <!-- Tombol Update Status (Dapat diakses kapan saja oleh Admin/Staff) -->
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalStatus<?= $r['id']; ?>" title="Ubah Status"><i class="fa-solid fa-clock-rotate-left"></i> Status</button>
                            
                            <!-- Tombol Return/Pengembalian (Jika berjalan) -->
                            <?php if ($r['status'] == 'Berjalan'): ?>
                                <a href="pengembalian.php?rental_id=<?= $r['id']; ?>" class="btn btn-sm btn-success text-white" title="Proses Pengembalian"><i class="fa-solid fa-rotate-left"></i> Return</a>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- MODAL UPDATE STATUS RENTAL -->
                    <div class="modal fade" id="modalStatus<?= $r['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content" style="border-radius: var(--radius-lg);">
                                <div class="modal-header border-0 pb-0">
                                    <h5 class="modal-title font-weight-bold">Ubah Status Transaksi</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="" method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="rental_id" value="<?= $r['id']; ?>">
                                        <div class="mb-3">
                                            <p class="text-muted" style="font-size: 13px;">Ubah status rental untuk invoice <strong><?= $r['invoice']; ?></strong>.</p>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Status Baru</label>
                                            <select name="status" class="form-select" required>
                                                <option value="Booking" <?= ($r['status'] == 'Booking') ? 'selected' : ''; ?>>Booking (Dipesan)</option>
                                                <option value="Diproses" <?= ($r['status'] == 'Diproses') ? 'selected' : ''; ?>>Diproses (Verifikasi/Pembayaran)</option>
                                                <option value="Berjalan" <?= ($r['status'] == 'Berjalan') ? 'selected' : ''; ?>>Berjalan (Kunci diserahkan)</option>
                                                <option value="Selesai" <?= ($r['status'] == 'Selesai') ? 'selected' : ''; ?>>Selesai (Mobil dikembalikan)</option>
                                                <option value="Batal" <?= ($r['status'] == 'Batal') ? 'selected' : ''; ?>>Batal (Pemesanan dibatalkan)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="update_status" class="btn btn-primary">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once 'footer.php';
?>
