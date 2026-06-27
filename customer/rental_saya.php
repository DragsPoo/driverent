<?php
// customer/rental_saya.php
// Daftar transaksi rental aktif customer, invoice & upload bukti bayar

require_once 'header.php';

// 1. PROSES UPLOAD BUKTI PEMBAYARAN
if (isset($_POST['upload_bukti'])) {
    $pembayaran_id = intval($_POST['pembayaran_id']);
    $invoice = escape($_POST['invoice']);
    $rental_id = intval($_POST['rental_id']);
    $metode = escape($_POST['metode_pembayaran']);

    if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] === 0) {
        $img_name = $_FILES['bukti_bayar']['name'];
        $img_size = $_FILES['bukti_bayar']['size'];
        $tmp_name = $_FILES['bukti_bayar']['tmp_name'];
        
        $img_explode = explode('.', $img_name);
        $img_ext = strtolower(end($img_explode));
        $allowed_ext = ['png', 'jpg', 'jpeg'];

        if (in_array($img_ext, $allowed_ext)) {
            if ($img_size <= 2097152) { // Max 2MB
                $bukti_name = 'bukti_' . $invoice . '_' . time() . '.' . $img_ext;
                
                // Buat folder assets/img/bukti jika belum ada
                if (!file_exists('../assets/img/bukti')) {
                    mkdir('../assets/img/bukti', 0777, true);
                }

                if (move_uploaded_file($tmp_name, "../assets/img/bukti/" . $bukti_name)) {
                    // Update database
                    mysqli_begin_transaction($koneksi);
                    try {
                        // A. Update bukti & metode di pembayaran
                        $tgl_sekarang = date('Y-m-d H:i:s');
                        $sql_pay = "UPDATE pembayaran SET 
                                        bukti_pembayaran = '$bukti_name', 
                                        metode_pembayaran = '$metode', 
                                        status_pembayaran = 'DP', 
                                        tanggal_bayar = '$tgl_sekarang' 
                                    WHERE id = $pembayaran_id";
                        mysqli_query($koneksi, $sql_pay);

                        // B. Update status rental ke 'Diproses' (Menunggu konfirmasi admin)
                        mysqli_query($koneksi, "UPDATE rental SET status = 'Diproses' WHERE id = $rental_id");

                        mysqli_commit($koneksi);
                        log_activity($_SESSION['user_id'], 'Upload Receipt', "Mengunggah bukti pembayaran untuk invoice $invoice");
                        $_SESSION['swal_success'] = 'Bukti pembayaran berhasil diunggah! Harap tunggu konfirmasi admin.';
                        header("Location: rental_saya.php");
                        exit;
                    } catch (Exception $e) {
                        mysqli_rollback($koneksi);
                        $_SESSION['error'] = 'Terjadi kesalahan database saat mengunggah bukti.';
                    }
                } else {
                    $_SESSION['error'] = 'Gagal menyimpan file bukti transfer ke server.';
                }
            } else {
                $_SESSION['error'] = 'Ukuran file gambar bukti maksimal 2MB!';
            }
        } else {
            $_SESSION['error'] = 'Format file gambar harus PNG, JPG, atau JPEG!';
        }
    } else {
        $_SESSION['error'] = 'File gambar bukti transfer wajib diunggah!';
    }
}

// 2. PROSES PEMBATALAN BOOKING (Hanya jika status 'Booking' dan pembayaran belum Lunas)
if (isset($_GET['cancel_id'])) {
    $rental_id = intval($_GET['cancel_id']);
    
    // Validasi kepemilikan rental dan status
    $rental_check = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT r.*, p.status_pembayaran 
                                                               FROM rental r 
                                                               JOIN pembayaran p ON r.id = p.rental_id 
                                                               WHERE r.id = $rental_id AND r.customer_id = $customer_id"));
    if ($rental_check) {
        if ($rental_check['status'] == 'Booking' && $rental_check['status_pembayaran'] != 'Lunas') {
            mysqli_begin_transaction($koneksi);
            try {
                $kendaraan_id = $rental_check['kendaraan_id'];
                $invoice = $rental_check['invoice'];

                // A. Ubah status rental ke 'Batal'
                mysqli_query($koneksi, "UPDATE rental SET status = 'Batal' WHERE id = $rental_id");

                // B. Kembalikan status mobil ke 'Tersedia'
                mysqli_query($koneksi, "UPDATE kendaraan SET status = 'Tersedia' WHERE id = $kendaraan_id");

                mysqli_commit($koneksi);
                log_activity($_SESSION['user_id'], 'Cancel Rental', "Membatalkan booking rental $invoice");
                $_SESSION['swal_success'] = 'Booking rental mobil berhasil dibatalkan!';
                header("Location: rental_saya.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $_SESSION['error'] = 'Terjadi kesalahan sistem, gagal membatalkan booking.';
            }
        } else {
            $_SESSION['error'] = 'Rental tidak dapat dibatalkan karena sudah diproses / lunas!';
        }
    }
}

// 3. AMBIL DATA RENTAL AKTIF CUSTOMER
$aktif_rentals = query("SELECT r.*, k.nama_kendaraan, k.plat_nomor, k.foto, 
                               p.id as pembayaran_id, p.status_pembayaran, p.bukti_pembayaran, p.metode_pembayaran 
                        FROM rental r 
                        JOIN kendaraan k ON r.kendaraan_id = k.id 
                        JOIN pembayaran p ON r.id = p.rental_id 
                        WHERE r.customer_id = $customer_id AND r.status IN ('Booking', 'Diproses', 'Berjalan') 
                        ORDER BY r.id DESC");
?>

<div class="card border-0 shadow-sm p-4">
    <h5 class="font-weight-bold mb-4"><i class="fa-solid fa-list-check text-primary me-2"></i> Rental Mobil Aktif Anda</h5>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Detail Mobil</th>
                    <th>Jadwal Sewa</th>
                    <th>Jadwal Kembali</th>
                    <th>Durasi</th>
                    <th>Total Biaya</th>
                    <th>Status Pembayaran</th>
                    <th>Status Rental</th>
                    <th style="width: 250px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(!empty($aktif_rentals)): ?>
                    <?php foreach($aktif_rentals as $r): ?>
                        <tr>
                            <td>
                                <a href="../admin/invoice.php?invoice=<?= $r['invoice']; ?>" target="_blank" class="text-primary font-weight-bold text-decoration-none">
                                    <?= $r['invoice']; ?>
                                </a>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="../assets/img/<?= !empty($r['foto']) && file_exists('../assets/img/'.$r['foto']) ? $r['foto'] : 'default.png'; ?>" class="rounded me-3 border" style="width: 60px; height: 40px; object-fit: contain;">
                                    <div>
                                        <h6 class="mb-0 font-weight-bold" style="font-size: 13px;"><?= htmlspecialchars($r['nama_kendaraan']); ?></h6>
                                        <span class="font-monospace text-uppercase" style="font-size: 11px; color: var(--text-muted);"><?= $r['plat_nomor']; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?= date('d-m-Y', strtotime($r['tanggal_rental'])); ?></td>
                            <td><?= date('d-m-Y', strtotime($r['tanggal_kembali'])); ?></td>
                            <td><?= $r['durasi']; ?> Hari</td>
                            <td><strong class="text-primary"><?= rupiah($r['total_harga']); ?></strong></td>
                            <td>
                                <?php if($r['status_pembayaran'] == 'Lunas'): ?>
                                    <span class="badge bg-success-subtle text-success">Lunas</span>
                                <?php elseif($r['status_pembayaran'] == 'DP'): ?>
                                    <span class="badge bg-warning-subtle text-warning">Verifikasi Admin</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger">Belum Bayar</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge-status badge-<?= strtolower($r['status']); ?>"><?= $r['status']; ?></span>
                            </td>
                            <td>
                                <!-- Tombol Cetak Nota -->
                                <a href="../admin/invoice.php?invoice=<?= $r['invoice']; ?>" target="_blank" class="btn btn-sm btn-info text-white" title="Cetak Nota"><i class="fa-solid fa-print"></i></a>

                                <!-- Tombol Bayar / Upload Bukti (Jika status pembayaran belum lunas/dp) -->
                                <?php if($r['status_pembayaran'] == 'Belum bayar'): ?>
                                    <button class="btn btn-sm btn-warning text-white" data-bs-toggle="modal" data-bs-target="#modalBayar<?= $r['id']; ?>"><i class="fa-solid fa-upload me-1"></i> Bayar</button>
                                <?php endif; ?>

                                <!-- Tombol Batalkan Booking (Jika status masih Booking dan belum upload bukti) -->
                                <?php if($r['status'] == 'Booking' && $r['status_pembayaran'] == 'Belum bayar'): ?>
                                    <a href="rental_saya.php?cancel_id=<?= $r['id']; ?>" class="btn btn-sm btn-outline-danger btn-delete" data-type="booking rental" title="Batalkan Booking"><i class="fa-solid fa-ban"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <!-- MODAL BAYAR / UPLOAD BUKTI -->
                        <div class="modal fade" id="modalBayar<?= $r['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content" style="border-radius: var(--radius-lg);">
                                    <div class="modal-header border-0 pb-0">
                                        <h5 class="modal-title font-weight-bold">Pembayaran - <?= $r['invoice']; ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form action="" method="POST" enctype="multipart/form-data">
                                        <div class="modal-body">
                                            <input type="hidden" name="rental_id" value="<?= $r['id']; ?>">
                                            <input type="hidden" name="pembayaran_id" value="<?= $r['pembayaran_id']; ?>">
                                            <input type="hidden" name="invoice" value="<?= $r['invoice']; ?>">

                                            <div class="bg-light p-3 rounded mb-3" style="font-size: 13px;">
                                                <span class="text-muted d-block">Jumlah Tagihan:</span>
                                                <strong class="text-primary fs-5"><?= rupiah($r['total_harga']); ?></strong>
                                                <hr class="my-2">
                                                <span class="text-muted d-block mb-1">Silakan Transfer Ke Rekening Berikut:</span>
                                                <strong>Bank BCA: 123-456-7890 (a/n DriveRent Indonesia)</strong><br>
                                                <strong>QRIS: (Silakan scan QR Code saat serah terima)</strong>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Metode Pembayaran</label>
                                                <select name="metode_pembayaran" class="form-select" required>
                                                    <option value="Transfer">Transfer Bank (BCA)</option>
                                                    <option value="QRIS">QRIS</option>
                                                    <option value="Cash">Cash (Tunai di Kantor)</option>
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Unggah Bukti Transfer Gambar</label>
                                                <input type="file" name="bukti_bayar" class="form-control" required>
                                                <small class="text-muted">Format: PNG, JPG, JPEG (Maks. 2MB)</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0 pt-0">
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="upload_bukti" class="btn btn-primary">Unggah Bukti</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Anda tidak memiliki sewa kendaraan yang sedang aktif berjalan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once 'footer.php';
?>
