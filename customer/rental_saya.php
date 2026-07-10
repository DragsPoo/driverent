<?php
// customer/rental_saya.php
// Daftar transaksi rental aktif customer, invoice & upload bukti bayar

require_once 'header.php';

// 1A. PROSES SIMULASI PEMBAYARAN INSTAN VIA API MIDTRANS
if (isset($_GET['payment_success']) && $_GET['payment_success'] == 1) {
    $rental_id = intval($_GET['rental_id']);
    $pembayaran_id = intval($_GET['pembayaran_id']);
    $metode = escape($_GET['metode']);
    $tgl_sekarang = date('Y-m-d H:i:s');
    
    mysqli_begin_transaction($koneksi);
    try {
        // A. Update status pembayaran ke Lunas
        $sql_pay = "UPDATE pembayaran SET 
                        status_pembayaran = 'Lunas', 
                        metode_pembayaran = '$metode', 
                        tanggal_bayar = '$tgl_sekarang' 
                    WHERE id = $pembayaran_id";
        mysqli_query($koneksi, $sql_pay);

        // B. Update status rental ke 'Diproses' (Menunggu driver/pengambilan)
        mysqli_query($koneksi, "UPDATE rental SET status = 'Diproses' WHERE id = $rental_id");

        mysqli_commit($koneksi);
        log_activity($_SESSION['user_id'], 'Payment API Success', "Pembayaran instan berhasil via API Midtrans ($metode) untuk rental ID $rental_id");
        $_SESSION['swal_success'] = 'Pembayaran instan via API Midtrans berhasil terverifikasi! Status rental diperbarui.';
        header("Location: rental_saya.php");
        exit;
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['error'] = 'Terjadi kesalahan sistem saat memproses pembayaran API.';
    }
}

// 1. PROSES UPLOAD BUKTI PEMBAYARAN
if (isset($_POST['upload_bukti'])) {
    $pembayaran_id = intval($_POST['pembayaran_id']);
    $invoice = escape($_POST['invoice']);
    $rental_id = intval($_POST['rental_id']);
    $metode = escape($_POST['metode_pembayaran']);

    // Check if method is Cash (Tunai)
    $is_cash = (strtolower($metode) === 'cash' || strtolower($metode) === 'tunai');

    if ($is_cash) {
        mysqli_begin_transaction($koneksi);
        try {
            // A. Update metode di pembayaran (tanpa mengunggah file bukti)
            $sql_pay = "UPDATE pembayaran SET 
                            bukti_pembayaran = NULL, 
                            metode_pembayaran = '$metode', 
                            status_pembayaran = 'Belum bayar', 
                            tanggal_bayar = NULL 
                        WHERE id = $pembayaran_id";
            mysqli_query($koneksi, $sql_pay);

            // B. Update status rental ke 'Diproses' (Menunggu konfirmasi admin)
            mysqli_query($koneksi, "UPDATE rental SET status = 'Diproses' WHERE id = $rental_id");

            mysqli_commit($koneksi);
            log_activity($_SESSION['user_id'], 'Select Cash Payment', "Memilih metode pembayaran tunai untuk invoice $invoice");
            $_SESSION['swal_success'] = 'Metode pembayaran Tunai berhasil dipilih! Silakan lakukan pembayaran secara langsung kepada staf kami saat serah terima kunci.';
            header("Location: rental_saya.php");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $_SESSION['error'] = 'Terjadi kesalahan database saat memproses metode tunai.';
        }
    } else {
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
                                <?php elseif($r['status_pembayaran'] == 'Dikembalikan'): ?>
                                    <span class="badge bg-info-subtle text-info">Dikembalikan</span>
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

                                             <!-- Transaction Status Tracker -->
                                             <div class="d-flex justify-content-between align-items-center mb-4 px-2 py-3 bg-light rounded" style="border-radius: var(--radius-md); font-size: 11px;">
                                                 <div class="text-center position-relative flex-fill">
                                                     <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center mx-auto mb-1 shadow-sm" style="width: 24px; height: 24px;"><i class="fa-solid fa-check" style="font-size: 10px;"></i></div>
                                                     <span class="font-weight-bold text-success" style="font-size: 9px;">Booking</span>
                                                 </div>
                                                 <div class="flex-fill border-top border-2 border-primary mb-3"></div>
                                                 <div class="text-center position-relative flex-fill">
                                                     <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-1 shadow-sm" style="width: 24px; height: 24px; font-weight: 700;">2</div>
                                                     <span class="font-weight-bold text-primary" style="font-size: 9px;">Bayar</span>
                                                 </div>
                                                 <div class="flex-fill border-top border-2 border-secondary mb-3" style="opacity: 0.5;"></div>
                                                 <div class="text-center position-relative flex-fill">
                                                     <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto mb-1 shadow-sm" style="width: 24px; height: 24px; font-weight: 700; opacity: 0.6;">3</div>
                                                     <span class="text-muted" style="font-size: 9px;">Verifikasi</span>
                                                 </div>
                                                 <div class="flex-fill border-top border-2 border-secondary mb-3" style="opacity: 0.5;"></div>
                                                 <div class="text-center position-relative flex-fill">
                                                     <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto mb-1 shadow-sm" style="width: 24px; height: 24px; font-weight: 700; opacity: 0.6;">4</div>
                                                     <span class="text-muted" style="font-size: 9px;">Jalan</span>
                                                 </div>
                                             </div>

                                             <!-- Navigation Pills -->
                                             <ul class="nav nav-pills nav-fill mb-3" role="tablist" style="background: #f1f5f9; padding: 4px; border-radius: 8px;">
                                                 <li class="nav-item" role="presentation">
                                                     <button class="nav-link active py-2" id="manual-tab-<?= $r['id']; ?>" data-bs-toggle="pill" data-bs-target="#manual-pane-<?= $r['id']; ?>" type="button" role="tab" aria-selected="true" style="font-size: 12px; font-weight: 600; border-radius: 6px;">Manual Transfer</button>
                                                 </li>
                                                 <li class="nav-item" role="presentation">
                                                     <button class="nav-link py-2" id="midtrans-tab-<?= $r['id']; ?>" data-bs-toggle="pill" data-bs-target="#midtrans-pane-<?= $r['id']; ?>" type="button" role="tab" aria-selected="false" style="font-size: 12px; font-weight: 600; border-radius: 6px;">Simulasi API Midtrans</button>
                                                 </li>
                                             </ul>

                                             <div class="tab-content">
                                                 <!-- PANE 1: MANUAL TRANSFER -->
                                                 <div class="tab-pane fade show active" id="manual-pane-<?= $r['id']; ?>" role="tabpanel" aria-labelledby="manual-tab-<?= $r['id']; ?>">
                                                     <div class="bg-light p-3 rounded mb-3 text-center" style="border-radius: var(--radius-md);">
                                                         <span class="text-muted d-block" style="font-size: 11px; font-weight: 500;">TOTAL TAGIHAN YANG HARUS DIBAYAR:</span>
                                                         <strong class="text-primary fs-4" style="font-family: 'Poppins', sans-serif;"><?= rupiah($r['total_harga']); ?></strong>
                                                     </div>

                                                     <label class="form-label font-weight-bold mb-2" style="font-size: 13px; color: var(--text-dark);"><i class="fa-solid fa-credit-card me-1 text-primary"></i> Pilih Metode Pembayaran</label>
                                                     
                                                     <!-- Grup Bank Transfer -->
                                                     <div class="mb-3">
                                                         <span class="text-muted d-block mb-2" style="font-size: 10px; font-weight: 700; letter-spacing: 0.5px; color: #64748b;">TRANSFER BANK (VERIFIKASI MANUAL)</span>
                                                         <div class="row g-2">
                                                             <!-- BCA -->
                                                             <div class="col-4">
                                                                 <div class="payment-method-card border p-2 text-center rounded active d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_bca_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'BCA')">
                                                                     <img src="../assets/img/bank/bca.png" alt="BCA" style="height: 18px; max-width: 90%; object-fit: contain;">
                                                                 </div>
                                                             </div>
                                                             <!-- Mandiri -->
                                                             <div class="col-4">
                                                                 <div class="payment-method-card border p-2 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_mandiri_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'Mandiri')">
                                                                     <img src="../assets/img/bank/mandiri.png" alt="Mandiri" style="height: 14px; max-width: 90%; object-fit: contain;">
                                                                 </div>
                                                             </div>
                                                             <!-- BNI -->
                                                             <div class="col-4">
                                                                 <div class="payment-method-card border p-2 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_bni_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'BNI')">
                                                                     <img src="../assets/img/bank/bni.png" alt="BNI" style="height: 18px; max-width: 90%; object-fit: contain;">
                                                                 </div>
                                                             </div>
                                                             <!-- BRI -->
                                                             <div class="col-4">
                                                                 <div class="payment-method-card border p-2 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_bri_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'BRI')">
                                                                     <img src="../assets/img/bank/bri.png" alt="BRI" style="height: 18px; max-width: 90%; object-fit: contain;">
                                                                 </div>
                                                             </div>
                                                             <!-- Permata -->
                                                             <div class="col-4">
                                                                 <div class="payment-method-card border p-2 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_permata_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'Permata')">
                                                                     <img src="../assets/img/bank/permata.png" alt="Permata" style="height: 18px; max-width: 90%; object-fit: contain;">
                                                                 </div>
                                                             </div>
                                                         </div>
                                                     </div>

                                                      <!-- Grup E-Wallet & Tunai -->
                                                      <div class="mb-3">
                                                          <span class="text-muted d-block mb-2" style="font-size: 10px; font-weight: 700; letter-spacing: 0.5px; color: #64748b;">E-WALLET & TUNAI (VERIFIKASI MANUAL)</span>
                                                          <div class="row g-2">
                                                              <!-- QRIS -->
                                                              <div class="col-4">
                                                                  <div class="payment-method-card border p-2 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_qris_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'QRIS')">
                                                                      <img src="../assets/img/bank/qris.png" alt="QRIS" style="height: 15px; max-width: 90%; object-fit: contain;">
                                                                  </div>
                                                              </div>
                                                              <!-- GoPay -->
                                                              <div class="col-4">
                                                                  <div class="payment-method-card border p-1 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_gopay_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'GoPay')">
                                                                      <img src="../assets/img/bank/gopay.png" alt="GoPay" style="height: 42px; max-width: 95%; object-fit: contain;">
                                                                  </div>
                                                              </div>
                                                              <!-- OVO -->
                                                              <div class="col-4">
                                                                  <div class="payment-method-card border p-2 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_ovo_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'OVO')">
                                                                      <img src="../assets/img/bank/ovo.png" alt="OVO" style="height: 20px; max-width: 90%; object-fit: contain;">
                                                                  </div>
                                                              </div>
                                                              <!-- DANA -->
                                                              <div class="col-4">
                                                                  <div class="payment-method-card border p-2 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_dana_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'DANA')">
                                                                      <img src="../assets/img/bank/dana.png" alt="DANA" style="height: 20px; max-width: 90%; object-fit: contain;">
                                                                  </div>
                                                              </div>
                                                              <!-- LinkAja -->
                                                              <div class="col-4">
                                                                  <div class="payment-method-card border p-2 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_linkaja_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'LinkAja')">
                                                                      <img src="../assets/img/bank/linkaja.png" alt="LinkAja" style="height: 26px; max-width: 90%; object-fit: contain;">
                                                                  </div>
                                                              </div>
                                                              <!-- ShopeePay -->
                                                              <div class="col-4">
                                                                  <div class="payment-method-card border p-1 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_shopeepay_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'ShopeePay')">
                                                                      <img src="../assets/img/bank/shopeepay.png" alt="ShopeePay" style="height: 45px; max-width: 95%; object-fit: contain;">
                                                                  </div>
                                                              </div>
                                                              <!-- Tunai -->
                                                              <div class="col-4">
                                                                  <div class="payment-method-card border p-2 text-center rounded d-flex align-items-center justify-content-center" style="cursor: pointer; height: 50px;" id="manual_method_cash_<?= $r['id']; ?>" onclick="switchManualMethod(<?= $r['id']; ?>, 'Cash')">
                                                                      <span class="font-weight-bold text-success" style="font-size: 11px;"><i class="fa-solid fa-money-bill-wave me-1"></i> TUNAI</span>
                                                                  </div>
                                                              </div>
                                                          </div>
                                                      </div>

                                                     <input type="hidden" name="metode_pembayaran" id="manual_metode_pembayaran_<?= $r['id']; ?>" value="BCA">

                                                     <!-- BCA details -->
                                                     <div id="manual_details_bca_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs" style="border-radius: var(--radius-md);">
                                                         <div class="d-flex align-items-center justify-content-between mb-2">
                                                             <span class="badge bg-primary-subtle text-primary fw-bold" style="font-size: 9px;">TRANSFER BANK BCA</span>
                                                             <span style="font-size: 11px; font-weight: 500; color: #64748b;">a/n PT DriveRent Indonesia</span>
                                                         </div>
                                                         <span class="text-muted d-block mb-1" style="font-size: 11px;">NOMOR REKENING:</span>
                                                         <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                             <strong class="font-monospace text-dark" style="font-size: 15px;">123-456-7890</strong>
                                                             <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 border-0" onclick="navigator.clipboard.writeText('123-456-7890'); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor Rekening BCA disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                         </div>
                                                     </div>

                                                     <!-- Mandiri details -->
                                                     <div id="manual_details_mandiri_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs d-none" style="border-radius: var(--radius-md);">
                                                         <div class="d-flex align-items-center justify-content-between mb-2">
                                                             <span class="badge bg-info-subtle text-info fw-bold" style="font-size: 9px;">TRANSFER BANK MANDIRI</span>
                                                             <span style="font-size: 11px; font-weight: 500; color: #64748b;">a/n PT DriveRent Indonesia</span>
                                                         </div>
                                                         <span class="text-muted d-block mb-1" style="font-size: 11px;">NOMOR REKENING:</span>
                                                         <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                             <strong class="font-monospace text-dark" style="font-size: 15px;">987-654-3210</strong>
                                                             <button type="button" class="btn btn-sm btn-outline-info py-1 px-2 border-0" onclick="navigator.clipboard.writeText('987-654-3210'); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor Rekening Mandiri disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                         </div>
                                                     </div>

                                                     <!-- BNI details -->
                                                     <div id="manual_details_bni_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs d-none" style="border-radius: var(--radius-md);">
                                                         <div class="d-flex align-items-center justify-content-between mb-2">
                                                             <span class="badge bg-danger-subtle text-danger fw-bold" style="font-size: 9px;">TRANSFER BANK BNI</span>
                                                             <span style="font-size: 11px; font-weight: 500; color: #64748b;">a/n PT DriveRent Indonesia</span>
                                                         </div>
                                                         <span class="text-muted d-block mb-1" style="font-size: 11px;">NOMOR REKENING:</span>
                                                         <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                             <strong class="font-monospace text-dark" style="font-size: 15px;">111-222-3333</strong>
                                                             <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 border-0" onclick="navigator.clipboard.writeText('111-222-3333'); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor Rekening BNI disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                         </div>
                                                     </div>

                                                     <!-- BRI details -->
                                                     <div id="manual_details_bri_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs d-none" style="border-radius: var(--radius-md);">
                                                         <div class="d-flex align-items-center justify-content-between mb-2">
                                                             <span class="badge bg-success-subtle text-success fw-bold" style="font-size: 9px;">TRANSFER BANK BRI</span>
                                                             <span style="font-size: 11px; font-weight: 500; color: #64748b;">a/n PT DriveRent Indonesia</span>
                                                         </div>
                                                         <span class="text-muted d-block mb-1" style="font-size: 11px;">NOMOR REKENING:</span>
                                                         <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                             <strong class="font-monospace text-dark" style="font-size: 15px;">444-555-6666</strong>
                                                             <button type="button" class="btn btn-sm btn-outline-success py-1 px-2 border-0" onclick="navigator.clipboard.writeText('444-555-6666'); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor Rekening BRI disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                         </div>
                                                     </div>

                                                     <!-- Permata details -->
                                                     <div id="manual_details_permata_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs d-none" style="border-radius: var(--radius-md);">
                                                         <div class="d-flex align-items-center justify-content-between mb-2">
                                                             <span class="badge bg-warning-subtle text-warning fw-bold" style="font-size: 9px;">TRANSFER BANK PERMATA</span>
                                                             <span style="font-size: 11px; font-weight: 500; color: #64748b;">a/n PT DriveRent Indonesia</span>
                                                         </div>
                                                         <span class="text-muted d-block mb-1" style="font-size: 11px;">NOMOR REKENING:</span>
                                                         <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                             <strong class="font-monospace text-dark" style="font-size: 15px;">777-888-9999</strong>
                                                             <button type="button" class="btn btn-sm btn-outline-warning py-1 px-2 border-0" onclick="navigator.clipboard.writeText('777-888-9999'); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor Rekening Permata disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                         </div>
                                                     </div>

                                                      <!-- QRIS details -->
                                                      <div id="manual_details_qris_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs text-center d-none" style="border-radius: var(--radius-md);">
                                                          <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                                                              <span class="badge bg-danger-subtle text-danger fw-bold" style="font-size: 9px;">E-WALLET / QRIS</span>
                                                              <span style="font-size: 11px; font-weight: 600; color: #ef4444;"><i class="fa-solid fa-bolt me-1"></i> QRIS INSTANT</span>
                                                          </div>
                                                          <span class="text-muted d-block mb-2" style="font-size: 11px; font-weight: 600;">SCAN KODE QRIS DI BAWAH UNTUK TRANSFER:</span>
                                                          <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=https://driverent.com/manual-pay/<?= $r['invoice']; ?>" alt="QRIS QR Code" class="img-fluid border p-1 rounded bg-white mb-2 shadow-sm" style="width: 140px; height: 140px;">
                                                          <small class="text-muted d-block" style="font-size: 10px;">Dukungan pembayaran: GoPay, OVO, Dana, LinkAja, ShopeePay, & Mobile Banking.</small>
                                                      </div>

                                                      <!-- GoPay details -->
                                                      <div id="manual_details_gopay_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs d-none" style="border-radius: var(--radius-md);">
                                                          <div class="d-flex align-items-center justify-content-between mb-2">
                                                              <span class="badge bg-primary-subtle text-primary fw-bold" style="font-size: 9px;">E-WALLET GOPAY</span>
                                                              <span style="font-size: 11px; font-weight: 500; color: #64748b;">a/n PT DriveRent Indonesia</span>
                                                          </div>
                                                          <span class="text-muted d-block mb-1" style="font-size: 11px;">NOMOR GOPAY MERCHANT:</span>
                                                          <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                              <strong class="font-monospace text-dark" style="font-size: 15px;">0812-3456-7890</strong>
                                                              <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 border-0" onclick="navigator.clipboard.writeText('0812-3456-7890'); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor GoPay disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                          </div>
                                                      </div>

                                                      <!-- OVO details -->
                                                      <div id="manual_details_ovo_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs d-none" style="border-radius: var(--radius-md);">
                                                          <div class="d-flex align-items-center justify-content-between mb-2">
                                                              <span class="badge bg-info-subtle text-info fw-bold" style="font-size: 9px;">E-WALLET OVO</span>
                                                              <span style="font-size: 11px; font-weight: 500; color: #64748b;">a/n PT DriveRent Indonesia</span>
                                                          </div>
                                                          <span class="text-muted d-block mb-1" style="font-size: 11px;">NOMOR OVO MERCHANT:</span>
                                                          <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                              <strong class="font-monospace text-dark" style="font-size: 15px;">0812-3456-7890</strong>
                                                              <button type="button" class="btn btn-sm btn-outline-info py-1 px-2 border-0" onclick="navigator.clipboard.writeText('0812-3456-7890'); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor OVO disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                          </div>
                                                      </div>

                                                      <!-- DANA details -->
                                                      <div id="manual_details_dana_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs d-none" style="border-radius: var(--radius-md);">
                                                          <div class="d-flex align-items-center justify-content-between mb-2">
                                                              <span class="badge bg-success-subtle text-success fw-bold" style="font-size: 9px;">E-WALLET DANA</span>
                                                              <span style="font-size: 11px; font-weight: 500; color: #64748b;">a/n PT DriveRent Indonesia</span>
                                                          </div>
                                                          <span class="text-muted d-block mb-1" style="font-size: 11px;">NOMOR DANA MERCHANT:</span>
                                                          <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                              <strong class="font-monospace text-dark" style="font-size: 15px;">0812-3456-7890</strong>
                                                              <button type="button" class="btn btn-sm btn-outline-success py-1 px-2 border-0" onclick="navigator.clipboard.writeText('0812-3456-7890'); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor DANA disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                          </div>
                                                      </div>

                                                      <!-- LinkAja details -->
                                                      <div id="manual_details_linkaja_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs d-none" style="border-radius: var(--radius-md);">
                                                          <div class="d-flex align-items-center justify-content-between mb-2">
                                                              <span class="badge bg-danger-subtle text-danger fw-bold" style="font-size: 9px;">E-WALLET LINKAJA</span>
                                                              <span style="font-size: 11px; font-weight: 500; color: #64748b;">a/n PT DriveRent Indonesia</span>
                                                          </div>
                                                          <span class="text-muted d-block mb-1" style="font-size: 11px;">NOMOR LINKAJA MERCHANT:</span>
                                                          <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                              <strong class="font-monospace text-dark" style="font-size: 15px;">0812-3456-7890</strong>
                                                              <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 border-0" onclick="navigator.clipboard.writeText('0812-3456-7890'); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor LinkAja disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                          </div>
                                                      </div>

                                                      <!-- ShopeePay details -->
                                                      <div id="manual_details_shopeepay_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs d-none" style="border-radius: var(--radius-md);">
                                                          <div class="d-flex align-items-center justify-content-between mb-2">
                                                              <span class="badge bg-warning-subtle text-warning fw-bold" style="font-size: 9px;">E-WALLET SHOPEEPAY</span>
                                                              <span style="font-size: 11px; font-weight: 500; color: #64748b;">a/n PT DriveRent Indonesia</span>
                                                          </div>
                                                          <span class="text-muted d-block mb-1" style="font-size: 11px;">NOMOR SHOPEEPAY MERCHANT:</span>
                                                          <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                              <strong class="font-monospace text-dark" style="font-size: 15px;">0812-3456-7890</strong>
                                                              <button type="button" class="btn btn-sm btn-outline-warning py-1 px-2 border-0" onclick="navigator.clipboard.writeText('0812-3456-7890'); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor ShopeePay disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                          </div>
                                                      </div>

                                                     <!-- Cash details -->
                                                     <div id="manual_details_cash_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-xs d-none" style="border-radius: var(--radius-md);">
                                                         <div class="d-flex align-items-center justify-content-between mb-2">
                                                             <span class="badge bg-success-subtle text-success fw-bold" style="font-size: 9px;">BAYAR TUNAI / CASH</span>
                                                             <span style="font-size: 11px; font-weight: 500; color: #64748b;">Kantor DriveRent</span>
                                                         </div>
                                                         <p class="text-muted mb-0" style="font-size: 12px; line-height: 1.5;">
                                                             Silakan lakukan pembayaran secara tunai (cash) langsung kepada staf kami saat serah terima kunci kendaraan di kantor DriveRent terdekat.
                                                        </p>
                                                     </div>

                                                     <div id="bukti_bayar_container_<?= $r['id']; ?>" class="mb-3">
                                                         <label class="form-label" style="font-size: 13px; font-weight: 500;">Unggah Bukti Transfer Gambar</label>
                                                         <input type="file" name="bukti_bayar" id="bukti_bayar_input_<?= $r['id']; ?>" class="form-control" required>
                                                         <small class="text-muted">Format: PNG, JPG, JPEG (Maks. 2MB)</small>
                                                     </div>
                                                     
                                                     <div class="text-end pt-2 border-top border-light-subtle">
                                                         <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                                         <button type="submit" name="upload_bukti" class="btn btn-primary btn-sm px-3">Unggah Bukti</button>
                                                     </div>
                                                 </div>

                                                 <!-- PANE 2: SIMULASI API MIDTRANS -->
                                                 <div class="tab-pane fade" id="midtrans-pane-<?= $r['id']; ?>" role="tabpanel" aria-labelledby="midtrans-tab-<?= $r['id']; ?>">
                                                     <div class="bg-light p-3 rounded mb-3 text-center" style="font-size: 13px; border: 1px solid rgba(37, 99, 235, 0.15);">
                                                         <div class="mb-2">
                                                             <svg xmlns="http://www.w3.org/2000/svg" width="90" height="20" viewBox="0 0 162 36" fill="none">
                                                                 <path d="M12.9 8.1H19.7V32.4H12.9V8.1Z" fill="#133D8D"/>
                                                                 <path d="M29.5 8.1H36.3V32.4H29.5V8.1Z" fill="#133D8D"/>
                                                                 <path d="M46.1 8.1H52.9V32.4H46.1V8.1Z" fill="#133D8D"/>
                                                                 <path d="M0 0H6.8V32.4H0V0Z" fill="#00A2E6"/>
                                                             </svg>
                                                             <span class="badge bg-primary-subtle text-primary border ms-2" style="font-size: 9px; vertical-align: middle;">SANDBOX SIMULATOR</span>
                                                         </div>
                                                         <span class="text-muted d-block">Jumlah Tagihan Instan:</span>
                                                         <strong class="text-primary fs-4"><?= rupiah($r['total_harga']); ?></strong>
                                                     </div>

                                                      <div class="mb-3">
                                                          <label class="form-label font-weight-bold" style="font-size: 13px; color: var(--text-dark);">Pilih Metode Pembayaran API</label>
                                                          <select class="form-select" onchange="switchApiMethod(<?= $r['id']; ?>, this.value)">
                                                              <option value="QRIS">QRIS</option>
                                                              <option value="GoPay">GoPay</option>
                                                              <option value="OVO">OVO</option>
                                                              <option value="DANA">DANA</option>
                                                              <option value="LinkAja">LinkAja</option>
                                                              <option value="ShopeePay">ShopeePay</option>
                                                              <option value="BCA Virtual Account">BCA Virtual Account</option>
                                                              <option value="Mandiri Virtual Account">Mandiri Virtual Account</option>
                                                              <option value="BNI Virtual Account">BNI Virtual Account</option>
                                                              <option value="BRI Virtual Account">BRI Virtual Account</option>
                                                              <option value="Permata Virtual Account">Permata Virtual Account</option>
                                                          </select>
                                                      </div>

                                                      <!-- QRIS Box -->
                                                      <div id="api_qris_box_<?= $r['id']; ?>" class="text-center p-3 border rounded mb-3 bg-white shadow-sm">
                                                          <span class="text-muted d-block mb-2" style="font-size: 11px; font-weight: 600;" id="api_qris_title_<?= $r['id']; ?>">SCAN KODE QRIS DI BAWAH INI:</span>
                                                          
                                                          <div id="api_qris_logo_container_<?= $r['id']; ?>" class="mb-2 d-none">
                                                              <img id="api_qris_logo_img_<?= $r['id']; ?>" src="" alt="Logo" style="height: 35px; object-fit: contain;">
                                                          </div>
                                                          
                                                          <div id="api_phone_input_container_<?= $r['id']; ?>" class="mb-3 text-start d-none">
                                                              <label class="form-label text-muted mb-1" style="font-size: 11px;">Masukkan Nomor Handphone Terdaftar:</label>
                                                              <div class="input-group input-group-sm">
                                                                  <span class="input-group-text bg-light">+62</span>
                                                                  <input type="text" class="form-control" placeholder="8123456789" style="font-size: 12px;">
                                                              </div>
                                                          </div>

                                                          <div id="api_qr_img_container_<?= $r['id']; ?>">
                                                              <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=https://driverent.com/pay/<?= $r['invoice']; ?>" alt="QRIS QR Code" class="img-fluid border p-1 rounded bg-white mb-2" style="width: 130px; height: 130px;">
                                                          </div>
                                                          
                                                          <span class="d-block text-danger font-monospace" style="font-size: 10px; font-weight: 600;"><i class="fa-solid fa-spinner fa-spin me-1"></i> MENUNGGU PEMBAYARAN...</span>
                                                      </div>

                                                      <!-- VA Box -->
                                                      <div id="api_va_box_<?= $r['id']; ?>" class="p-3 border rounded mb-3 bg-white shadow-sm d-none">
                                                          <span class="text-muted d-block mb-1" style="font-size: 11px; font-weight: 600;" id="api_va_title_<?= $r['id']; ?>">BCA VIRTUAL ACCOUNT:</span>
                                                          <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border">
                                                              <strong class="font-monospace text-primary" style="font-size: 16px;" id="api_va_number_<?= $r['id']; ?>" data-invoice-digits="<?= preg_replace('/[^0-9]/', '', $r['invoice']); ?>">88012<?= preg_replace('/[^0-9]/', '', $r['invoice']); ?></strong>
                                                              <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 border-0" onclick="navigator.clipboard.writeText(document.getElementById('api_va_number_<?= $r['id']; ?>').innerText); Swal.fire({toast:true,position:'top-end',icon:'success',title:'Nomor VA disalin!',showConfirmButton:false,timer:1500});"><i class="fa-regular fa-copy"></i></button>
                                                          </div>
                                                      </div>       
                                                      <div class="text-end pt-2 border-top border-light-subtle">
                                                         <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                                         <a href="rental_saya.php?payment_success=1&rental_id=<?= $r['id']; ?>&pembayaran_id=<?= $r['pembayaran_id']; ?>&metode=QRIS" id="api_pay_btn_<?= $r['id']; ?>" class="btn btn-primary btn-sm px-3 font-weight-bold"><i class="fa-solid fa-circle-check me-1"></i> SIMULASIKAN SUKSES API</a>
                                                     </div>
                                                 </div>
                                             </div>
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

 <script>
 function switchManualMethod(rentalId, method) {
     // Set hidden field value
     document.getElementById('manual_metode_pembayaran_' + rentalId).value = method;

     // Toggle active class on buttons
     $(`#modalBayar${rentalId} .payment-method-card`).removeClass('active');
     
     $(`#manual_method_bca_${rentalId}`).removeClass('active');
     $(`#manual_method_mandiri_${rentalId}`).removeClass('active');
     $(`#manual_method_bni_${rentalId}`).removeClass('active');
     $(`#manual_method_bri_${rentalId}`).removeClass('active');
     $(`#manual_method_permata_${rentalId}`).removeClass('active');
     $(`#manual_method_qris_${rentalId}`).removeClass('active');
     $(`#manual_method_gopay_${rentalId}`).removeClass('active');
     $(`#manual_method_ovo_${rentalId}`).removeClass('active');
     $(`#manual_method_dana_${rentalId}`).removeClass('active');
     $(`#manual_method_linkaja_${rentalId}`).removeClass('active');
     $(`#manual_method_shopeepay_${rentalId}`).removeClass('active');
     $(`#manual_method_cash_${rentalId}`).removeClass('active');
     
     if (method === 'BCA') $(`#manual_method_bca_${rentalId}`).addClass('active');
     if (method === 'Mandiri') $(`#manual_method_mandiri_${rentalId}`).addClass('active');
     if (method === 'BNI') $(`#manual_method_bni_${rentalId}`).addClass('active');
     if (method === 'BRI') $(`#manual_method_bri_${rentalId}`).addClass('active');
     if (method === 'Permata') $(`#manual_method_permata_${rentalId}`).addClass('active');
     if (method === 'QRIS') $(`#manual_method_qris_${rentalId}`).addClass('active');
     if (method === 'GoPay') $(`#manual_method_gopay_${rentalId}`).addClass('active');
     if (method === 'OVO') $(`#manual_method_ovo_${rentalId}`).addClass('active');
     if (method === 'DANA') $(`#manual_method_dana_${rentalId}`).addClass('active');
     if (method === 'LinkAja') $(`#manual_method_linkaja_${rentalId}`).addClass('active');
     if (method === 'ShopeePay') $(`#manual_method_shopeepay_${rentalId}`).addClass('active');
     if (method === 'Cash') $(`#manual_method_cash_${rentalId}`).addClass('active');

     // Toggle instruction detail boxes
     $(`#manual_details_bca_${rentalId}`).addClass('d-none');
     $(`#manual_details_mandiri_${rentalId}`).addClass('d-none');
     $(`#manual_details_bni_${rentalId}`).addClass('d-none');
     $(`#manual_details_bri_${rentalId}`).addClass('d-none');
     $(`#manual_details_permata_${rentalId}`).addClass('d-none');
     $(`#manual_details_qris_${rentalId}`).addClass('d-none');
     $(`#manual_details_gopay_${rentalId}`).addClass('d-none');
     $(`#manual_details_ovo_${rentalId}`).addClass('d-none');
     $(`#manual_details_dana_${rentalId}`).addClass('d-none');
     $(`#manual_details_linkaja_${rentalId}`).addClass('d-none');
     $(`#manual_details_shopeepay_${rentalId}`).addClass('d-none');
     $(`#manual_details_cash_${rentalId}`).addClass('d-none');
     
     $(`#manual_details_${method.toLowerCase()}_${rentalId}`).removeClass('d-none');

     // Toggle file upload visibility and requirement for Cash method
     if (method === 'Cash') {
         $(`#bukti_bayar_container_${rentalId}`).addClass('d-none');
         $(`#bukti_bayar_input_${rentalId}`).removeAttr('required');
         $(`#modalBayar${rentalId} button[name="upload_bukti"]`).text('Konfirmasi Tunai');
     } else {
         $(`#bukti_bayar_container_${rentalId}`).removeClass('d-none');
         $(`#bukti_bayar_input_${rentalId}`).attr('required', 'required');
         $(`#modalBayar${rentalId} button[name="upload_bukti"]`).text('Unggah Bukti');
     }
 }

  function switchApiMethod(rentalId, value) {
      const qrisBox = document.getElementById('api_qris_box_' + rentalId);
      const vaBox = document.getElementById('api_va_box_' + rentalId);
      const payBtn = document.getElementById('api_pay_btn_' + rentalId);
      const vaTitle = document.getElementById('api_va_title_' + rentalId);
      const vaNumber = document.getElementById('api_va_number_' + rentalId);
      
      const qrisTitle = document.getElementById('api_qris_title_' + rentalId);
      const logoContainer = document.getElementById('api_qris_logo_container_' + rentalId);
      const logoImg = document.getElementById('api_qris_logo_img_' + rentalId);
      const phoneContainer = document.getElementById('api_phone_input_container_' + rentalId);
      const qrContainer = document.getElementById('api_qr_img_container_' + rentalId);
      
      const invoiceDigits = vaNumber.getAttribute('data-invoice-digits');
      
      // List of e-wallets
      const ewallets = ['QRIS', 'GoPay', 'OVO', 'DANA', 'LinkAja', 'ShopeePay'];
      
      if (ewallets.includes(value)) {
          qrisBox.classList.remove('d-none');
          vaBox.classList.add('d-none');
          
          // Reset default QRIS
          logoContainer.classList.add('d-none');
          phoneContainer.classList.add('d-none');
          qrContainer.classList.remove('d-none');
          qrisTitle.innerHTML = "SCAN KODE QRIS DI BAWAH INI:";
          
          if (value !== 'QRIS') {
              // Custom E-wallet
              logoContainer.classList.remove('d-none');
              logoImg.src = `../assets/img/bank/${value.toLowerCase()}.png`;
              logoImg.alt = value;
              
              if (value === 'OVO' || value === 'DANA') {
                  phoneContainer.classList.remove('d-none');
                  qrContainer.classList.add('d-none');
                  qrisTitle.innerHTML = `PEMBAYARAN VIA ${value.toUpperCase()}:`;
              } else {
                  qrisTitle.innerHTML = `SCAN KODE QR ${value.toUpperCase()} DI BAWAH INI:`;
              }
          }
      } else {
          qrisBox.classList.add('d-none');
          vaBox.classList.remove('d-none');
          
          let prefix = '88012';
          let bankName = 'BCA';
          
          if (value.includes('BCA')) {
              prefix = '88012';
              bankName = 'BCA';
          } else if (value.includes('Mandiri')) {
              prefix = '89012';
              bankName = 'MANDIRI';
          } else if (value.includes('BNI')) {
              prefix = '87012';
              bankName = 'BNI';
          } else if (value.includes('BRI')) {
              prefix = '86012';
              bankName = 'BRI';
          } else if (value.includes('Permata')) {
              prefix = '85012';
              bankName = 'PERMATA';
          }
          
          vaTitle.innerHTML = bankName + ' VIRTUAL ACCOUNT:';
          vaNumber.innerHTML = prefix + invoiceDigits;
      }
      
      // Update link
      const modalEl = document.getElementById('modalBayar' + rentalId);
      const payId = modalEl.querySelector('input[name="pembayaran_id"]').value;
      const url = `rental_saya.php?payment_success=1&rental_id=${rentalId}&pembayaran_id=${payId}&metode=${encodeURIComponent(value)}`;
      payBtn.setAttribute('href', url);
  }
 </script>
