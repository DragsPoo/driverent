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

// Fetch data promo aktif untuk validasi JS
$today = date('Y-m-d');
$query_active_promos = "SELECT id, kode_promo, diskon, nama_promo FROM promo WHERE tanggal_mulai <= '$today' AND tanggal_selesai >= '$today'";
$result_active_promos = mysqli_query($koneksi, $query_active_promos);
$active_promos_list = [];
if ($result_active_promos) {
    while ($row = mysqli_fetch_assoc($result_active_promos)) {
        $active_promos_list[] = [
            'id' => intval($row['id']),
            'kode' => strtoupper($row['kode_promo']),
            'diskon' => intval($row['diskon']),
            'nama' => $row['nama_promo']
        ];
    }
}

// Fetch ulasan khusus mobil ini
$reviews = query("SELECT * FROM testimoni WHERE status = 'Aktif' AND kendaraan_id = $id ORDER BY created_at DESC");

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

        // Hitung promo jika ada
        $promo_id = isset($_POST['promo_id']) && !empty($_POST['promo_id']) ? intval($_POST['promo_id']) : null;
        $diskon = 0;
        if ($promo_id) {
            $today = date('Y-m-d');
            $promo_query = mysqli_query($koneksi, "SELECT * FROM promo WHERE id = $promo_id AND tanggal_mulai <= '$today' AND tanggal_selesai >= '$today'");
            if (mysqli_num_rows($promo_query) > 0) {
                $promo_data = mysqli_fetch_assoc($promo_query);
                $diskon = intval($promo_data['diskon']);
            } else {
                $promo_id = null;
            }
        }

        $total_harga_awal = $durasi * $harga_perhari;
        $potongan = floor($total_harga_awal * ($diskon / 100));
        $total_harga = $total_harga_awal - $potongan;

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
                $promo_id_val = $promo_id ? $promo_id : 'NULL';
                $query_rental = "INSERT INTO rental (invoice, customer_id, kendaraan_id, promo_id, tanggal_rental, tanggal_kembali, durasi, harga_perhari, total_harga, status) 
                                 VALUES ('$invoice', $customer_id, $kendaraan_id, $promo_id_val, '$tgl_rental', '$tgl_kembali', $durasi, $harga_perhari, $total_harga, 'Booking')";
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
                $promo_log = $promo_id ? " (Menggunakan promo ID $promo_id)" : "";
                log_activity($_SESSION['user_id'], 'Rental Booking', 'Booking mobil ' . $mobil['nama_kendaraan'] . ' dengan nomor invoice ' . $invoice . $promo_log);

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
                <img id="main-car-image" src="assets/img/<?= !empty($mobil['foto']) ? $mobil['foto'] : 'default.png'; ?>" class="img-fluid rounded" style="max-height: 380px; object-fit: contain;" alt="<?= $mobil['nama_kendaraan']; ?>">
            </div>
            
            <!-- Gallery Thumbnails (Aesthetic enhancement) -->
            <div class="row g-2">
                <div class="col-3">
                    <img src="assets/img/<?= !empty($mobil['foto']) ? $mobil['foto'] : 'default.png'; ?>" class="img-fluid gallery-thumbnail active" style="height: 70px; object-fit: cover; width: 100%;" alt="Thumb 1">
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
                                <div class="mb-3">
                                    <label for="kode_promo" class="form-label" style="font-size: 13px; font-weight: 500; color: #475569;">Gunakan Kode Promo (Opsional)</label>
                                    <div class="input-group">
                                        <input type="text" id="kode_promo" class="form-control border-primary" style="font-size: 14px; text-transform: uppercase;">
                                        <button type="button" id="btn_cek_promo" class="btn btn-primary" style="font-size: 13px; font-weight: 600;">Terapkan</button>
                                    </div>
                                    <div id="promo_status_feedback" class="form-text mt-1 d-none" style="font-size: 12px; font-weight: 500;"></div>
                                </div>
                                <input type="hidden" id="promo_id" name="promo_id" value="">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-12">
                                        <label for="durasi" class="form-label" style="font-size: 13px; font-weight: 500; color: #475569;">Durasi Sewa (Hari)</label>
                                        <input type="text" id="durasi" name="durasi" class="form-control bg-light" readonly value="0">
                                    </div>
                                </div>
                                
                                <!-- Detail Rincian Biaya (Aesthetic Summary Panel) -->
                                <div id="summary_rincian" class="card bg-light border-0 p-3 mb-3 d-none" style="border-radius: var(--radius-md);">
                                    <h6 class="font-weight-bold text-dark mb-3" style="font-size: 13px; letter-spacing: 0.5px;"><i class="fa-solid fa-receipt text-primary me-2"></i> RINCIAN BIAYA</h6>
                                    <div class="d-flex justify-content-between mb-2" style="font-size: 13px;">
                                        <span class="text-muted">Biaya Sewa (<span id="summary_durasi">0</span> Hari):</span>
                                        <span id="summary_sewa_awal" class="font-weight-bold text-dark">Rp 0</span>
                                    </div>
                                    <div id="summary_promo_row" class="d-flex justify-content-between mb-2 text-success d-none" style="font-size: 13px;">
                                        <span>Potongan Diskon (<span id="summary_diskon_persen">0</span>%):</span>
                                        <span id="summary_potongan" class="font-weight-bold">-Rp 0</span>
                                    </div>
                                    <hr class="my-2 border-secondary opacity-25">
                                    <div class="d-flex justify-content-between align-items-center" style="font-size: 14px;">
                                        <span class="font-weight-bold text-dark">Total Pembayaran:</span>
                                        <span id="summary_total_akhir" class="font-weight-bold text-primary fs-5">Rp 0</span>
                                    </div>
                                </div>

                                <input type="hidden" id="total_harga" name="total_harga" value="0">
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
            <!-- Ulasan Section (Testimoni Khusus Mobil Ini) -->
            <div class="card border-0 shadow-sm p-4 mt-4 bg-white" style="border-radius: var(--radius-lg);">
                <h5 class="font-weight-bold mb-3 text-primary"><i class="fa-solid fa-comments me-2"></i> Ulasan Pengguna (<?= count($reviews); ?>)</h5>
                <hr class="text-muted opacity-25 my-3">
                
                <?php if (!empty($reviews)): ?>
                    <div class="row g-3">
                        <?php foreach ($reviews as $rev): ?>
                            <div class="col-12">
                                <div class="p-3 border rounded bg-light-subtle">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="d-flex align-items-center">
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px; font-weight: bold; font-size: 13px;">
                                                <?= strtoupper(substr($rev['nama_customer'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <strong style="font-size: 13px;"><?= htmlspecialchars($rev['nama_customer']); ?></strong>
                                                <span class="text-muted d-block" style="font-size: 10px;">Customer Terverifikasi</span>
                                            </div>
                                        </div>
                                        <div class="text-warning">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <i class="fa-<?= $i <= $rev['rating'] ? 'solid' : 'regular'; ?> fa-star me-0.5" style="font-size: 11px;"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="text-dark mb-1" style="font-size: 13px; font-style: italic; line-height: 1.6;">
                                        "<?= htmlspecialchars($rev['komentar']); ?>"
                                    </p>
                                    <span class="text-muted d-block text-end" style="font-size: 10px;">
                                        <i class="fa-regular fa-clock me-1"></i> <?= date('d M Y', strtotime($rev['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <div class="fs-2 mb-2 text-muted"><i class="fa-regular fa-comment-dots"></i></div>
                        <p class="mb-0" style="font-size: 13px;">Belum ada ulasan untuk mobil ini. Jadilah yang pertama menyewa dan memberikan ulasan!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    const activePromos = <?= json_encode($active_promos_list); ?>;
</script>
<?php
require_once 'footer.php';
?>
