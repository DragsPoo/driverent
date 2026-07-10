<?php
// promo.php
// Halaman daftar promo aktif DriveRent

require_once 'header.php';

// Ambil data promo aktif
$today = date('Y-m-d');
$query = "SELECT * FROM promo WHERE tanggal_mulai <= '$today' AND tanggal_selesai >= '$today' ORDER BY id DESC";
$result = mysqli_query($koneksi, $query);

// Fungsi untuk menjana kode promo secara dinamis berdasarkan judul
function generate_promo_code($title, $discount) {
    $words = explode(' ', $title);
    $code_word = 'PROMO';
    if (count($words) >= 3) {
        if (strcasecmp($words[count($words)-1], 'Ceria') === 0) {
            $code_word = 'CERIA';
        } else {
            $code_word = $words[1];
        }
    } elseif (count($words) == 2) {
        $code_word = $words[1];
    } else {
        $code_word = $words[0];
    }
    // Clean and uppercase
    $code_word = strtoupper(preg_replace('/[^a-zA-Z]/', '', $code_word));
    if ($code_word === 'BARU' || $code_word === 'MEMBER' || $code_word === 'VOUCHER') {
        $code_word = 'NEW';
    }
    return $code_word . $discount;
}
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
            <?php while($promo = mysqli_fetch_assoc($result)): 
                $kode_promo = !empty($promo['kode_promo']) ? htmlspecialchars($promo['kode_promo']) : generate_promo_code($promo['nama_promo'], $promo['diskon']);
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card card-hover border-0 shadow-sm overflow-hidden h-100" style="border-radius: var(--radius-lg);">
                        <!-- Banner Header (Solid Blue Box matching laptop photo - scaled down for 3 columns) -->
                        <div class="bg-primary text-white p-3 text-center d-flex flex-column align-items-center justify-content-center" style="height: 145px; position: relative;">
                            <!-- White ticket cutout icon -->
                            <i class="fa-solid fa-ticket-simple mb-2" style="font-size: 38px; opacity: 0.95;"></i>
                            <h3 class="font-weight-bold mb-0" style="letter-spacing: 0.5px; font-size: 22px;">DISKON <?= $promo['diskon']; ?>%</h3>
                            <span class="badge bg-white text-primary mt-1.5 font-weight-bold px-2.5 py-1.5" style="border-radius: 50px; font-size: 10px;">HEMAT BANYAK</span>
                        </div>
                        <div class="card-body p-3.5 d-flex flex-column">
                            <h5 class="card-title font-weight-bold text-dark mb-2" style="font-size: 16px;"><?= htmlspecialchars($promo['nama_promo']); ?></h5>
                            <p class="text-muted mb-3" style="font-size: 12.5px; line-height: 1.6; min-height: 48px;"><?= nl2br(htmlspecialchars($promo['deskripsi'])); ?></p>
                            
                            <!-- Dashed Border Code Box matching laptop photo -->
                            <div class="p-2 bg-primary-subtle text-center rounded-3 mb-3" style="border: 2px dashed rgba(37, 99, 235, 0.4); background-color: #eef2ff !important;">
                                <span class="text-muted d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px; font-weight: 600;">SALIN KODE PROMO:</span>
                                <h4 class="text-primary font-weight-bold mb-0" style="letter-spacing: 1px; font-size: 18px;"><?= $kode_promo; ?></h4>
                            </div>

                            <div class="mt-auto border-top border-light pt-3.5 d-flex justify-content-between align-items-center" style="font-size: 11px; color: #64748b;">
                                <span><i class="fa-regular fa-calendar text-primary me-1"></i> Mulai: <?= date('d M Y', strtotime($promo['tanggal_mulai'])); ?></span>
                                <span><i class="fa-regular fa-calendar-check text-danger me-1"></i> Selesai: <?= date('d M Y', strtotime($promo['tanggal_selesai'])); ?></span>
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
