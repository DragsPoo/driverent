<?php
// kontak.php
// Halaman Kontak Kami DriveRent

require_once 'header.php';

$success_msg = '';
if (isset($_POST['kirim_pesan'])) {
    $nama = escape($_POST['nama']);
    $email = escape($_POST['email']);
    $subjek = escape($_POST['subjek']);
    $pesan = escape($_POST['pesan']);

    // Simulasi pengiriman pesan
    $success_msg = 'Pesan Anda berhasil dikirim! Tim kami akan segera menghubungi Anda.';
    
    // Log activity if logged in
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NULL';
    log_activity($user_id, 'Contact Inquiry', 'Pesan kontak dikirim oleh: ' . $email);
}
?>

<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Kontak</li>
        </ol>
    </nav>

    <div class="text-center mb-5">
        <span class="text-primary font-weight-bold" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Hubungi Kami</span>
        <h2 class="mb-0 mt-1 font-weight-bold">Ada Pertanyaan? Hubungi Kami</h2>
        <p class="text-muted mt-2">Tim customer service kami siap melayani Anda sepanjang waktu.</p>
    </div>

    <?php if (!empty($success_msg)): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm" role="alert" style="border-radius: var(--radius-md);">
            <i class="fa-solid fa-circle-check me-2"></i> <?= $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-5">
        <!-- Info Kontak (5 Kolom) -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: var(--radius-lg); background: white;">
                <h4 class="font-weight-bold mb-4">Informasi Kontak</h4>
                
                <div class="d-flex align-items-start mb-4">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 mt-1" style="width: 45px; height: 45px; flex-shrink: 0; font-size: 18px;">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>
                    <div>
                        <h6 class="font-weight-bold mb-1">Alamat Kantor</h6>
                        <p class="text-muted mb-0" style="font-size: 14px; line-height: 1.6;">Jl. Jenderal Sudirman No. 123, Kota Pekanbaru, Riau, Indonesia</p>
                    </div>
                </div>

                <div class="d-flex align-items-start mb-4">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 mt-1" style="width: 45px; height: 45px; flex-shrink: 0; font-size: 18px;">
                        <i class="fa-solid fa-phone"></i>
                    </div>
                    <div>
                        <h6 class="font-weight-bold mb-1">Telepon / WhatsApp</h6>
                        <p class="text-muted mb-0" style="font-size: 14px; line-height: 1.6;">(0761) 123456 <br>0812-3456-7890</p>
                    </div>
                </div>

                <div class="d-flex align-items-start mb-4">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 mt-1" style="width: 45px; height: 45px; flex-shrink: 0; font-size: 18px;">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                    <div>
                        <h6 class="font-weight-bold mb-1">E-mail Resmi</h6>
                        <p class="text-muted mb-0" style="font-size: 14px; line-height: 1.6;">info@driverent.com <br>support@driverent.com</p>
                    </div>
                </div>

                <!-- Google Maps Placeholder (Aesthetic) -->
                <div class="mt-auto border-top pt-4">
                    <h6 class="font-weight-bold mb-3">Peta Lokasi</h6>
                    <div class="bg-light rounded d-flex align-items-center justify-content-center text-muted" style="height: 180px; border: 1px solid var(--border-color);">
                        <div class="text-center">
                            <i class="fa-solid fa-map-location-dot mb-2 text-primary" style="font-size: 32px;"></i>
                            <p class="mb-0" style="font-size: 12px;">Map Pekanbaru Office</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Kontak (7 Kolom) -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: var(--radius-lg); background: white;">
                <h4 class="font-weight-bold mb-4">Kirim Pesan</h4>
                <form action="" method="POST">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="nama" class="form-label" style="font-size: 13px; font-weight: 500; color: #475569;">Nama Anda</label>
                            <input type="text" name="nama" id="nama" class="form-control" placeholder="Masukkan nama" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label" style="font-size: 13px; font-weight: 500; color: #475569;">Email Anda</label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="nama@email.com" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="subjek" class="form-label" style="font-size: 13px; font-weight: 500; color: #475569;">Subjek</label>
                        <input type="text" name="subjek" id="subjek" class="form-control" placeholder="Pertanyaan umum / Kerjasama" required>
                    </div>
                    <div class="mb-4">
                        <label for="pesan" class="form-label" style="font-size: 13px; font-weight: 500; color: #475569;">Pesan Lengkap</label>
                        <textarea name="pesan" id="pesan" rows="6" class="form-control" placeholder="Tuliskan detail pesan Anda di sini..." required></textarea>
                    </div>
                    <button type="submit" name="kirim_pesan" class="btn btn-primary px-4 py-2 font-weight-bold"><i class="fa-solid fa-paper-plane me-2"></i> KIRIM PESAN</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
