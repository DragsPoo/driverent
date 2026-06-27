<?php
// promo.php
// Halaman daftar promo aktif DriveRent

require_once 'header.php';

// Ambil data promo aktif
$today = date('Y-m-d');
$query = "SELECT * FROM promo WHERE tanggal_mulai <= '$today' AND tanggal_selesai >= '$today' ORDER BY id DESC";
$result = mysqli_query($koneksi, $query);
?>

<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Promo</li>
        </ol>
    </nav>

    <div class="text-center mb-5">
        <span class="text-primary font-weight-bold" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Penawaran Istimewa</span>
        <h2 class="mb-0 mt-1 font-weight-bold">Promo Rental Kendaraan</h2>
        <p class="text-muted mt-2">Dapatkan potongan harga menarik untuk berbagai pilihan mobil dengan kode promo kami.</p>
    </div>

    <div class="row g-4 justify-content-center">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while($promo = mysqli_fetch_assoc($result)): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card card-hover border-0 shadow-sm overflow-hidden h-100" style="border-radius: var(--radius-lg);">
                        <!-- Banner Header -->
                        <div class="bg-primary text-white p-4 text-center d-flex flex-column align-items-center justify-content-center" style="height: 180px;">
                            <i class="fa-solid fa-ticket-simple mb-3" style="font-size: 45px; opacity: 0.9;"></i>
                            <h3 class="font-weight-bold mb-0">DISKON <?= $promo['diskon']; ?>%</h3>
                            <span class="badge bg-white text-primary mt-2 font-weight-bold px-3 py-2" style="border-radius: 50px; font-size: 11px;">HEMAT BANYAK</span>
                        </div>
                        <div class="card-body p-4 d-flex flex-column">
                            <h5 class="card-title font-weight-bold text-dark mb-2"><?= htmlspecialchars($promo['nama_promo']); ?></h5>
                            <p class="text-muted mb-4" style="font-size: 14px; line-height: 1.6;"><?= nl2br(htmlspecialchars($promo['deskripsi'])); ?></p>
                            
                            <div class="mt-auto border-top border-light pt-3 d-flex justify-content-between align-items-center" style="font-size: 12px; color: var(--text-muted);">
                                <span><i class="fa-regular fa-calendar-days me-1 text-primary"></i> Mulai: <?= date('d M Y', strtotime($promo['tanggal_mulai'])); ?></span>
                                <span><i class="fa-regular fa-calendar-check me-1 text-danger"></i> Selesai: <?= date('d M Y', strtotime($promo['tanggal_selesai'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <div class="text-muted mb-3" style="font-size: 48px;"><i class="fa-solid fa-tags"></i></div>
                <h5 class="text-dark font-weight-bold">Belum Ada Promo Aktif</h5>
                <p class="text-muted">Nantikan penawaran menarik kami selanjutnya di halaman ini.</p>
                <a href="mobil.php" class="btn btn-primary px-4 mt-2">Lihat Daftar Mobil</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once 'footer.php';
?>
