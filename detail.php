<?php
// detail.php
// Halaman Detail Kendaraan & Form Booking

require_once 'header.php';

// Ambil ID kendaraan dari URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch data kendaraan
$query = "SELECT k.*, cat.nama_kategori FROM kendaraan k 
          JOIN kategori cat ON k.kategori_id = cat.id 
          WHERE k.id = $id";
$result = mysqli_query($koneksi, $query);

if (mysqli_num_rows($result) === 0) {
    echo "<div class='container py-5 text-center'><h3>Kendaraan tidak ditemukan!</h3><a href='mobil.php' class='btn btn-primary mt-3'>Kembali</a></div>";
    require_once 'footer.php';
    exit;
}

$mobil = mysqli_fetch_assoc($result);

// Logika Proses Booking
$error = '';
if (isset($_POST['booking'])) {
    // Pastikan user sudah login
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    // Pastikan user adalah Customer
    if ($_SESSION['role_id'] != 3) {
        $error = 'Hanya akun Customer yang dapat melakukan booking kendaraan!';
    } else {
        $customer_id = $_SESSION['customer_id'];
        $kendaraan_id = $mobil['id'];
        $tgl_rental = escape($_POST['tanggal_rental']);
        $tgl_kembali = escape($_POST['tanggal_kembali']);
        $durasi = intval($_POST['durasi']);
        $harga_perhari = $mobil['harga'];
        $total_harga = $durasi * $harga_perhari;

        // Validasi input tanggal
        $today = date('Y-m-d');
        if (empty($tgl_rental) || empty($tgl_kembali)) {
            $error = 'Tanggal rental dan tanggal kembali wajib diisi!';
        } else if ($tgl_rental < $today) {
            $error = 'Tanggal rental tidak boleh kurang dari hari ini!';
        } else if ($tgl_kembali <= $tgl_rental) {
            $error = 'Tanggal kembali harus setelah tanggal rental!';
        } else if ($durasi <= 0) {
            $error = 'Durasi rental tidak valid!';
        } else {
            // Generate Invoice Number
            $rand_num = str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
            $invoice = 'INV-' . date('Ymd') . '-' . $rand_num;

            // Jalankan transaksi database
            mysqli_begin_transaction($koneksi);

            try {
                // 1. Simpan Transaksi Rental
                $query_rental = "INSERT INTO rental (invoice, customer_id, kendaraan_id, tanggal_rental, tanggal_kembali, durasi, harga_perhari, total_harga, status) 
                                 VALUES ('$invoice', $customer_id, $kendaraan_id, '$tgl_rental', '$tgl_kembali', $durasi, $harga_perhari, $total_harga, 'Booking')";
                mysqli_query($koneksi, $query_rental);
                $rental_id = mysqli_insert_id($koneksi);

                // 2. Buat Transaksi Pembayaran Kosong (Belum Bayar)
                $query_pembayaran = "INSERT INTO pembayaran (rental_id, invoice, customer_id, total_bayar, metode_pembayaran, status_pembayaran) 
                                     VALUES ($rental_id, '$invoice', $customer_id, $total_harga, 'Transfer', 'Belum bayar')";
                mysqli_query($koneksi, $query_pembayaran);

                // 3. Buat Catatan Pengembalian Kosong (Belum Kembali)
                $query_pengembalian = "INSERT INTO pengembalian (rental_id, invoice, denda, status_kembali) 
                                       VALUES ($rental_id, '$invoice', 50000.00, 'Belum Kembali')";
                mysqli_query($koneksi, $query_pengembalian);

                // 4. Update status kendaraan menjadi 'Disewa' agar tidak di-double booking
                $query_update_mobil = "UPDATE kendaraan SET status = 'Disewa' WHERE id = $kendaraan_id";
                mysqli_query($koneksi, $query_update_mobil);

                // Commit Transaksi
                mysqli_commit($koneksi);

                // Log Activity
                log_activity($_SESSION['user_id'], 'Rental Booking', 'Booking mobil ' . $mobil['nama_kendaraan'] . ' dengan nomor invoice ' . $invoice);

                // Set success SweetAlert in session
                $_SESSION['swal_success'] = 'Booking Berhasil! Silakan lengkapi pembayaran Anda di Dashboard Customer.';
                header("Location: customer/rental_saya.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $error = 'Terjadi kesalahan sistem. Transaksi gagal diproses.';
            }
        }
    }
}
?>

<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
            <li class="breadcrumb-item"><a href="mobil.php" class="text-decoration-none">Daftar Mobil</a></li>
            <li class="breadcrumb-item active" aria-current="page">Detail Kendaraan</li>
        </ol>
    </nav>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm" role="alert" style="border-radius: var(--radius-md);">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-5">
        <!-- Gallery Foto Kendaraan (6 Kolom) -->
        <div class="col-lg-6">
            <div class="card p-3 border-0 shadow-sm mb-3 text-center" style="border-radius: var(--radius-lg); background: white;">
                <img id="main-car-image" src="assets/img/<?= $mobil['foto'] != 'default.png' && file_exists('assets/img/'.$mobil['foto']) ? $mobil['foto'] : 'default.png'; ?>" class="img-fluid rounded" style="max-height: 380px; object-fit: contain;" alt="<?= $mobil['nama_kendaraan']; ?>">
            </div>
            
            <!-- Gallery Thumbnails (Aesthetic enhancement) -->
            <div class="row g-2">
                <div class="col-3">
                    <img src="assets/img/<?= $mobil['foto'] != 'default.png' && file_exists('assets/img/'.$mobil['foto']) ? $mobil['foto'] : 'default.png'; ?>" class="img-fluid gallery-thumbnail active" style="height: 70px; object-fit: cover; width: 100%;" alt="Thumb 1">
                </div>
                <div class="col-3">
                    <div class="bg-light rounded gallery-thumbnail d-flex align-items-center justify-content-center" style="height: 70px; cursor: pointer; border: 1px dashed #cbd5e1;">
                        <i class="fa-solid fa-camera text-muted" style="font-size: 20px;"></i>
                    </div>
                </div>
                <div class="col-3">
                    <div class="bg-light rounded gallery-thumbnail d-flex align-items-center justify-content-center" style="height: 70px; cursor: pointer; border: 1px dashed #cbd5e1;">
                        <i class="fa-solid fa-camera text-muted" style="font-size: 20px;"></i>
                    </div>
                </div>
                <div class="col-3">
                    <div class="bg-light rounded gallery-thumbnail d-flex align-items-center justify-content-center" style="height: 70px; cursor: pointer; border: 1px dashed #cbd5e1;">
                        <i class="fa-solid fa-camera text-muted" style="font-size: 20px;"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Spesifikasi & Booking Form (6 Kolom) -->
        <div class="col-lg-6">
            <!-- Spec Details -->
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="text-primary font-weight-bold" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px;"><?= $mobil['nama_kategori']; ?></span>
                        <h2 class="mb-0 mt-1 font-weight-bold"><?= $mobil['nama_kendaraan']; ?></h2>
                    </div>
                    <div>
                        <?php if ($mobil['status'] == 'Tersedia'): ?>
                            <span class="badge-status badge-tersedia d-inline-block fs-6 px-3 py-2">Tersedia</span>
                        <?php elseif ($mobil['status'] == 'Disewa'): ?>
                            <span class="badge-status badge-disewa d-inline-block fs-6 px-3 py-2">Disewa</span>
                        <?php else: ?>
                            <span class="badge-status badge-maintenance d-inline-block fs-6 px-3 py-2">Maintenance</span>
                        <?php endif; ?>
                    </div>
                </div>
                <h4 class="text-primary font-weight-bold mb-4"><?= rupiah($mobil['harga']); ?> <span class="text-muted fs-6 font-weight-normal">/ Hari</span></h4>
                
                <h5 class="font-weight-bold mb-3">Deskripsi Kendaraan</h5>
                <p class="text-muted" style="line-height: 1.7; font-size: 15px;"><?= nl2br(htmlspecialchars($mobil['deskripsi'])); ?></p>
            </div>

            <!-- Detail Specs Table -->
            <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: var(--radius-lg); background: white;">
                <h5 class="font-weight-bold mb-3"><i class="fa-solid fa-circle-info text-primary me-2"></i> Spesifikasi Kendaraan</h5>
                <div class="row g-3" style="font-size: 14px;">
                    <div class="col-6 col-md-4">
                        <span class="text-muted d-block">Merk</span>
                        <strong><?= $mobil['merk']; ?></strong>
                    </div>
                    <div class="col-6 col-md-4">
                        <span class="text-muted d-block">Tahun</span>
                        <strong><?= $mobil['tahun']; ?></strong>
                    </div>
                    <div class="col-6 col-md-4">
                        <span class="text-muted d-block">Plat Nomor</span>
                        <strong><?= $mobil['plat_nomor']; ?></strong>
                    </div>
                    <div class="col-6 col-md-4">
                        <span class="text-muted d-block">Kapasitas</span>
                        <strong><?= $mobil['kapasitas']; ?> Penumpang</strong>
                    </div>
                    <div class="col-6 col-md-4">
                        <span class="text-muted d-block">Bahan Bakar</span>
                        <strong><?= $mobil['bahan_bakar']; ?></strong>
                    </div>
                    <div class="col-6 col-md-4">
                        <span class="text-muted d-block">Transmisi</span>
                        <strong><?= $mobil['transmisi']; ?></strong>
                    </div>
                </div>
            </div>

            <!-- Booking Section -->
            <?php if ($mobil['status'] == 'Tersedia'): ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role_id'] == 3): ?>
                        <!-- Form Booking -->
                        <div class="card border-primary shadow-sm p-4" style="border-radius: var(--radius-lg); background: white;">
                            <h5 class="font-weight-bold mb-4 text-primary"><i class="fa-solid fa-calendar-days me-2"></i> Form Sewa Kendaraan</h5>
                            <form action="" method="POST">
                                <input type="hidden" id="harga_perhari" value="<?= $mobil['harga']; ?>">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="tanggal_rental" class="form-label" style="font-size: 13px; font-weight: 500; color: #475569;">Tanggal Mulai Sewa</label>
                                        <input type="date" name="tanggal_rental" id="tanggal_rental" class="form-control" required min="<?= date('Y-m-d'); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="tanggal_kembali" class="form-label" style="font-size: 13px; font-weight: 500; color: #475569;">Tanggal Pengembalian</label>
                                        <input type="date" name="tanggal_kembali" id="tanggal_kembali" class="form-control" required min="<?= date('Y-m-d', strtotime('+1 day')); ?>">
                                    </div>
                                </div>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <label for="durasi" class="form-label" style="font-size: 13px; font-weight: 500; color: #475569;">Durasi Sewa (Hari)</label>
                                        <input type="text" id="durasi" name="durasi" class="form-control bg-light" readonly value="0">
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label" style="font-size: 13px; font-weight: 500; color: #475569;">Estimasi Total Tarif</label>
                                        <input type="text" id="total_harga_display" class="form-control bg-light text-primary font-weight-bold fs-5" readonly value="Rp 0">
                                        <input type="hidden" id="total_harga" name="total_harga" value="0">
                                    </div>
                                </div>
                                <button type="submit" name="booking" class="btn btn-primary w-100 py-3 font-weight-bold"><i class="fa-solid fa-circle-check me-2"></i> BOOKING SEKARANG</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <!-- Logged in as Admin/Staff -->
                        <div class="alert alert-warning mb-0" style="border-radius: var(--radius-md);">
                            <i class="fa-solid fa-triangle-exclamation me-2"></i> Akun Admin/Staff tidak dapat menyewa kendaraan. Silakan gunakan akun Customer.
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Logged out -->
                    <div class="card p-4 text-center border-0 shadow-sm" style="border-radius: var(--radius-lg); background: white;">
                        <h5 class="font-weight-bold mb-3">Ingin Menyewa Mobil Ini?</h5>
                        <p class="text-muted" style="font-size: 14px;">Silakan login terlebih dahulu untuk melakukan pemesanan kendaraan.</p>
                        <div class="d-flex gap-2 justify-content-center">
                            <a href="login.php" class="btn btn-primary px-4"><i class="fa-solid fa-right-to-bracket me-2"></i> Login</a>
                            <a href="register.php" class="btn btn-outline-primary px-4">Register</a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Vehicle is not available -->
                <div class="alert alert-danger mb-0" style="border-radius: var(--radius-md);">
                    <i class="fa-solid fa-circle-xmark me-2"></i> Kendaraan ini sedang tidak tersedia untuk disewa (Sedang disewa customer lain / Maintenance).
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
