<?php
// index.php
// Halaman depan / Landing Page DriveRent

require_once 'header.php';

// 1. Ambil data kategori untuk form pencarian
$query_kat = "SELECT * FROM kategori";
$result_kat = mysqli_query($koneksi, $query_kat);

// 2. Ambil 15 kendaraan terbaru / populer yang tersedia
$query_mobil = "SELECT k.*, cat.nama_kategori FROM kendaraan k 
                JOIN kategori cat ON k.kategori_id = cat.id 
                WHERE k.status = 'Tersedia' ORDER BY k.id DESC LIMIT 15";
$result_mobil = mysqli_query($koneksi, $query_mobil);

$mobil_list = [];
if ($result_mobil) {
    while ($row = mysqli_fetch_assoc($result_mobil)) {
        $mobil_list[] = $row;
    }
}
$chunks = array_chunk($mobil_list, 4);

// 3. Ambil data promo aktif
$today = date('Y-m-d');
$query_promo = "SELECT * FROM promo WHERE tanggal_mulai <= '$today' AND tanggal_selesai >= '$today'";
$result_promo = mysqli_query($koneksi, $query_promo);

// 4. Ambil data testimoni aktif khusus yang dipilih untuk beranda depan (tampilkan_di_home = 'Ya')
$query_testi = "SELECT * FROM testimoni WHERE status = 'Aktif' AND tampilkan_di_home = 'Ya' ORDER BY created_at DESC LIMIT 3";
$result_testi = mysqli_query($koneksi, $query_testi);

// 5. Ambil data statistik dinamis (Pelanggan, Armada, Transaksi, Pengalaman)
$stat_customers = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM customers"))['total'] ?? 0;
$stat_mobil = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kendaraan WHERE status != 'Nonaktif'"))['total'] ?? 0;
$stat_rental = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM rental"))['total'] ?? 0;
$tahun_pengalaman = max(10, date('Y') - 2016); // Dynamic experience with a minimum fallback of 10 years
?>

<!-- 1. Hero Banner Carousel (Cinematic Full-Bleed SpaceX Style) -->
<section class="hero-section p-0">
    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-interval="false">
        <div class="carousel-indicators" style="bottom: 40px; z-index: 10;">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1" style="width: 30px; height: 3px;"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1" aria-label="Slide 2" style="width: 30px; height: 3px;"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2" aria-label="Slide 3" style="width: 30px; height: 3px;"></button>
        </div>
        <div class="carousel-inner">
            <!-- Slide 1 -->
            <div class="carousel-item active" style="height: 88vh; position: relative; overflow: hidden; background-color: #0f172a;">
                <img src="assets/img/hero_slide_1.png" class="position-absolute w-100 h-100 start-0 top-0" style="object-fit: cover; object-position: 62% 65%; z-index: 1;" alt="Premium Sedan Ocean Drive">
                <div class="position-absolute w-100 h-100 start-0 top-0" style="background: linear-gradient(to right, rgba(15, 23, 42, 0.8) 0%, rgba(15, 23, 42, 0.4) 60%, rgba(15, 23, 42, 0.2) 100%); z-index: 2;"></div>
                <div class="container h-100 position-relative d-flex align-items-center" style="z-index: 3;">
                    <div class="row w-100">
                        <div class="col-lg-7 text-start">
                            <span class="font-weight-bold text-uppercase mb-2 d-block" style="font-size: 12px; letter-spacing: 2px; font-family: 'Poppins', sans-serif; color: #60a5fa !important;">Sewa Lepas Kunci</span>
                            <h1 class="text-white mb-2" style="font-size: 2.6rem; font-weight: 800; line-height: 1.2; font-family: 'Poppins', sans-serif; text-transform: uppercase;">
                                Rental Mobil Premium <br><span style="color: #60a5fa;">di Kota Anda</span>
                            </h1>
                            <p class="text-white-50 mb-3" style="max-width: 550px; font-size: 14px; line-height: 1.7; font-weight: 400;">
                                Temukan kenyamanan berkendara sejati dengan armada mobil MPV, SUV, & Sedan premium terbaik. Bersih, wangi, terawat, dan siap mengantar perjalanan Anda.
                            </p>
                            <a href="mobil.php" class="btn btn-outline-white px-4 py-2.5" style="font-size: 12px; font-weight: 600; letter-spacing: 1.5px;">
                                JELAJAHI ARMADA <i class="fa-solid fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Slide 2 -->
            <div class="carousel-item" style="height: 88vh; position: relative; overflow: hidden; background-color: #0f172a;">
                <img src="assets/img/hero_slide_2.png" class="position-absolute w-100 h-100 start-0 top-0" style="object-fit: cover; object-position: 65% 78%; z-index: 1;" alt="Luxury SUV Mountain Villa">
                <div class="position-absolute w-100 h-100 start-0 top-0" style="background: linear-gradient(to right, rgba(15, 23, 42, 0.8) 0%, rgba(15, 23, 42, 0.4) 60%, rgba(15, 23, 42, 0.2) 100%); z-index: 2;"></div>
                <div class="container h-100 position-relative d-flex align-items-center" style="z-index: 3;">
                    <div class="row w-100">
                        <div class="col-lg-7 text-start">
                            <span class="font-weight-bold text-uppercase mb-2 d-block" style="font-size: 12px; letter-spacing: 2px; font-family: 'Poppins', sans-serif; color: #f87171 !important;">Hemat & Efisien</span>
                            <h1 class="text-white mb-2" style="font-size: 2.6rem; font-weight: 800; line-height: 1.2; font-family: 'Poppins', sans-serif; text-transform: uppercase;">
                                Nikmati Promo Seru <br><span style="color: #f87171;">Diskon Hingga 20%</span>
                            </h1>
                            <p class="text-white-50 mb-3" style="max-width: 550px; font-size: 14px; line-height: 1.7; font-weight: 400;">
                                Sewa hemat tanpa ribet! Gunakan voucher promo aktif kami sekarang dan nikmati liburan keluarga impian dengan armada SUV tangguh atau Hatchback lincah.
                            </p>
                            <a href="promo.php" class="btn btn-outline-white px-4 py-2.5" style="font-size: 12px; font-weight: 600; letter-spacing: 1.5px;">
                                LIHAT PROMO <i class="fa-solid fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Slide 3 -->
            <div class="carousel-item" style="height: 88vh; position: relative; overflow: hidden; background-color: #0f172a;">
                <img src="assets/img/hero_slide_3.png" class="position-absolute w-100 h-100 start-0 top-0" style="object-fit: cover; object-position: 65% 75%; z-index: 1;" alt="Sporty Sedan Forest Highway">
                <div class="position-absolute w-100 h-100 start-0 top-0" style="background: linear-gradient(to right, rgba(15, 23, 42, 0.8) 0%, rgba(15, 23, 42, 0.4) 60%, rgba(15, 23, 42, 0.2) 100%); z-index: 2;"></div>
                <div class="container h-100 position-relative d-flex align-items-center" style="z-index: 3;">
                    <div class="row w-100">
                        <div class="col-lg-7 text-start">
                            <span class="font-weight-bold text-uppercase mb-2 d-block" style="font-size: 12px; letter-spacing: 2px; font-family: 'Poppins', sans-serif; color: #4ade80 !important;">Sporty & Elegan</span>
                            <h1 class="text-white mb-2" style="font-size: 2.6rem; font-weight: 800; line-height: 1.2; font-family: 'Poppins', sans-serif; text-transform: uppercase;">
                                Performa Maksimal <br><span style="color: #4ade80;">Dengan Sedan Civic</span>
                            </h1>
                            <p class="text-white-50 mb-3" style="max-width: 550px; font-size: 14px; line-height: 1.7; font-weight: 400;">
                                Rasakan performa mesin turbo dengan sewa lepas kunci Honda Civic RS. Menunjang penampilan profesional Anda di setiap pertemuan bisnis krusial.
                            </p>
                            <a href="mobil.php" class="btn btn-outline-white px-4 py-2.5" style="font-size: 12px; font-weight: 600; letter-spacing: 1.5px;">
                                SEWA SEKARANG <i class="fa-solid fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Controls -->
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev" style="width: 5%;">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next" style="width: 5%;">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>
</section>



<!-- 3. Statistik Section -->
<section class="py-5 mt-5">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-users"></i></div>
                    <h3><?= $stat_customers; ?>+</h3>
                    <p class="text-muted mb-0">Pelanggan Puas</p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-car"></i></div>
                    <h3><?= $stat_mobil; ?>+</h3>
                    <p class="text-muted mb-0">Armada Mobil</p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-handshake"></i></div>
                    <h3><?= $stat_rental; ?>+</h3>
                    <p class="text-muted mb-0">Transaksi Rental</p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-award"></i></div>
                    <h3><?= $tahun_pengalaman; ?>+</h3>
                    <p class="text-muted mb-0">Tahun Pengalaman</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. Kendaraan Populer (Multi-Card Slider) -->
<section class="py-5 bg-light-subtle">
    <div class="container">
        <div class="text-center mb-5">
            <span class="text-primary font-weight-bold" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Katalog Armada</span>
            <h2 class="mb-0 mt-1">Kendaraan Populer</h2>
            <p class="text-muted mt-2">Geser untuk melihat 15 armada kendaraan terbaik kami yang siap disewa.</p>
        </div>
        
        <?php if (!empty($chunks)): ?>
            <div id="carsCarousel" class="carousel slide" data-bs-interval="false">
                <div class="carousel-inner">
                    <?php foreach ($chunks as $index => $chunk): ?>
                        <div class="carousel-item <?= $index === 0 ? 'active' : ''; ?>">
                            <div class="row g-4 justify-content-center">
                                <?php foreach ($chunk as $mobil): ?>
                                    <div class="col-lg-3 col-md-6">
                                        <div class="card card-hover h-100">
                                            <!-- Foto mobil -->
                                            <div class="bg-light-wrapper">
                                                <img src="assets/img/<?= $mobil['foto'] != 'default.png' && file_exists('assets/img/'.$mobil['foto']) ? $mobil['foto'] : 'default.png'; ?>" alt="<?= $mobil['nama_kendaraan']; ?>">
                                            </div>
                                            <div class="card-body d-flex flex-column p-3">
                                                <span class="badge bg-primary-subtle text-primary mb-1.5 align-self-start px-3 py-2" style="font-size: 11px; font-weight: 600; border-radius: 50px;">
                                                    <?= $mobil['nama_kategori']; ?>
                                                </span>
                                                <h5 class="card-title mb-1"><?= $mobil['nama_kendaraan']; ?></h5>
                                                <p class="text-muted mb-2" style="font-size: 13px;"><?= $mobil['merk']; ?> - <?= $mobil['tahun']; ?></p>
                                                
                                                <div class="row g-2 mb-3 text-muted" style="font-size: 12px; font-weight: 500;">
                                                    <div class="col-6"><i class="fa-solid fa-gears text-primary me-2"></i><?= $mobil['transmisi']; ?></div>
                                                    <div class="col-6"><i class="fa-solid fa-users text-primary me-2"></i><?= $mobil['kapasitas']; ?> Kursi</div>
                                                    <div class="col-6"><i class="fa-solid fa-gas-pump text-primary me-2"></i><?= $mobil['bahan_bakar']; ?></div>
                                                    <div class="col-6">
                                                        <span class="badge-status badge-tersedia d-inline-block">Tersedia</span>
                                                    </div>
                                                </div>
                                                
                                                <div class="mt-auto d-flex justify-content-between align-items-center pt-2.5 border-top border-light-subtle">
                                                    <div>
                                                        <span class="text-muted d-block" style="font-size: 11px;">Tarif Sewa</span>
                                                        <strong class="text-primary font-weight-bold" style="font-size: 16px;"><?= rupiah($mobil['harga']); ?></strong><span class="text-muted" style="font-size: 11px;">/hari</span>
                                                    </div>
                                                    <a href="detail.php?id=<?= $mobil['id']; ?>" class="btn btn-primary px-3 btn-sm" style="border-radius: var(--radius-md);"><i class="fa-solid fa-calendar-check me-1"></i> RENTAL</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Controls -->
                <div class="d-flex justify-content-center gap-3 mt-4">
                    <button class="btn btn-outline-primary rounded-circle d-flex align-items-center justify-content-center" type="button" data-bs-target="#carsCarousel" data-bs-slide="prev" style="width: 45px; height: 45px;">
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                    <button class="btn btn-outline-primary rounded-circle d-flex align-items-center justify-content-center" type="button" data-bs-target="#carsCarousel" data-bs-slide="next" style="width: 45px; height: 45px;">
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <p class="text-muted">Tidak ada kendaraan tersedia saat ini.</p>
            </div>
        <?php endif; ?>
        
        <div class="text-center mt-5">
            <a href="mobil.php" class="btn btn-outline-primary px-4 py-2 font-weight-bold" style="border-radius: var(--radius-md);"><i class="fa-solid fa-car-rear me-2"></i> LIHAT SEMUA MOBIL</a>
        </div>
    </div>
</section>

<!-- 5. Keunggulan Section -->
<section class="py-5 mt-3">
    <div class="container">
        <div class="text-center mb-5">
            <span class="text-primary font-weight-bold" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Mengapa Memilih Kami</span>
            <h2 class="mb-0 mt-1">Keunggulan DriveRent</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-3">
                <div class="card p-4 text-center border-0 shadow-sm h-100">
                    <div class="mb-3 text-primary" style="font-size: 40px;"><i class="fa-solid fa-shield-halved"></i></div>
                    <h5>Keamanan Terjamin</h5>
                    <p class="text-muted mb-0" style="font-size: 14px;">Semua armada dilindungi asuransi dan dalam kondisi mesin prima yang dipelihara berkala.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-4 text-center border-0 shadow-sm h-100">
                    <div class="mb-3 text-success" style="font-size: 40px;"><i class="fa-solid fa-tags"></i></div>
                    <h5>Harga Terbaik</h5>
                    <p class="text-muted mb-0" style="font-size: 14px;">Kami menawarkan tarif sewa yang kompetitif dan transparan tanpa ada biaya tersembunyi.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-4 text-center border-0 shadow-sm h-100">
                    <div class="mb-3 text-warning" style="font-size: 40px;"><i class="fa-solid fa-headset"></i></div>
                    <h5>Dukungan 24/7</h5>
                    <p class="text-muted mb-0" style="font-size: 14px;">Tim layanan pelanggan kami siap membantu Anda kapan pun Anda membutuhkannya.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-4 text-center border-0 shadow-sm h-100">
                    <div class="mb-3 text-info" style="font-size: 40px;"><i class="fa-solid fa-road"></i></div>
                    <h5>Layanan Antar Jemput</h5>
                    <p class="text-muted mb-0" style="font-size: 14px;">Kami menyediakan layanan pengantaran kendaraan langsung ke lokasi atau bandara Anda.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 6. Promo Section -->
<?php if (mysqli_num_rows($result_promo) > 0): ?>
<section class="py-5 bg-primary-subtle text-dark">
    <div class="container">
        <div class="text-center mb-5">
            <span class="text-primary font-weight-bold" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Penawaran Spesial</span>
            <h2 class="mb-0 mt-1">Promo Terbatas</h2>
        </div>
        <div class="row g-4 justify-content-center">
            <?php while($promo = mysqli_fetch_assoc($result_promo)): ?>
                <div class="col-md-6 col-lg-5">
                    <div class="card bg-white border-0 shadow-sm overflow-hidden h-100">
                        <div class="row g-0 h-100">
                            <div class="col-sm-5 bg-light d-flex align-items-center justify-content-center p-3" style="min-height: 180px;">
                                <div class="text-center text-primary">
                                    <i class="fa-solid fa-ticket" style="font-size: 48px;"></i>
                                    <div class="h2 font-weight-bold mt-2 mb-0"><?= $promo['diskon']; ?>%</div>
                                    <span class="badge bg-primary" style="font-size: 10px;">DISKON</span>
                                </div>
                            </div>
                            <div class="col-sm-7 p-4 d-flex flex-column">
                                <h5 class="card-title font-weight-bold"><?= $promo['nama_promo']; ?></h5>
                                <p class="text-muted mb-3" style="font-size: 13px;"><?= $promo['deskripsi']; ?></p>
                                <div class="mt-auto border-top border-light-subtle pt-2" style="font-size: 11px; color: var(--text-muted);">
                                    <i class="fa-regular fa-calendar-check me-1"></i> Berlaku s.d. <?= date('d M Y', strtotime($promo['tanggal_selesai'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- 8. Testimoni Section -->
<section id="testimoni" class="py-5 bg-light-subtle">
    <div class="container">
        <div class="text-center mb-5">
            <span class="text-primary font-weight-bold" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Ulasan Pelanggan</span>
            <h2 class="mb-0 mt-1">Testimoni Pengguna</h2>
        </div>
        <div class="row g-4 justify-content-center">
            <?php if (mysqli_num_rows($result_testi) > 0): ?>
                <?php while($testi = mysqli_fetch_assoc($result_testi)): ?>
                    <div class="col-md-4">
                        <div class="card border-0 p-4 shadow-sm h-100">
                            <div class="d-flex text-warning mb-3">
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <i class="fa-<?= $i <= $testi['rating'] ? 'solid' : 'regular'; ?> fa-star me-1"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="text-muted mb-4" style="font-style: italic; font-size: 14px; line-height: 1.6;">
                                "<?= htmlspecialchars($testi['komentar']); ?>"
                            </p>
                            <div class="d-flex align-items-center mt-auto">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center font-weight-bold" style="width: 45px; height: 45px; font-size: 16px;">
                                    <?= strtoupper(substr($testi['nama_customer'], 0, 1)); ?>
                                </div>
                                <div class="ms-3">
                                    <h6 class="mb-0 font-weight-bold text-dark"><?= htmlspecialchars($testi['nama_customer']); ?></h6>
                                    <span class="text-muted" style="font-size: 12px;">Customer Terverifikasi</span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center py-4">
                    <p class="text-muted">Belum ada testimoni.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- 9. CTA Section (Call to Action) -->
<section class="py-5 bg-dark text-white text-center position-relative overflow-hidden" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%) !important;">
    <div class="position-absolute w-100 h-100 start-0 top-0" style="background: radial-gradient(circle, rgba(37,99,235,0.12) 0%, rgba(15,23,42,0) 70%); pointer-events: none;"></div>
    <div class="container py-4 position-relative" style="z-index: 2;">
        <h2 class="text-white font-weight-bold mb-3" style="font-size: 2.2rem; font-family: 'Poppins', sans-serif; text-transform: uppercase; letter-spacing: -0.5px;">Siap Memulai Perjalanan Anda?</h2>
        <p class="text-white-50 mb-4 mx-auto" style="max-width: 600px; font-size: 15px; line-height: 1.7;">
            Pesan kendaraan premium Anda sekarang secara lepas kunci atau dengan driver berpengalaman. Nikmati keamanan, kenyamanan, dan pelayanan terbaik bersama DriveRent.
        </p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="mobil.php" class="btn btn-primary btn-lg px-4 py-2.5 font-weight-bold" style="border-radius: var(--radius-md); font-size: 14px;"><i class="fa-solid fa-calendar-days me-2"></i> SEWA SEKARANG</a>
            <a href="kontak.php" class="btn btn-outline-light btn-lg px-4 py-2.5 font-weight-bold" style="border-radius: var(--radius-md); font-size: 14px; border: 1.5px solid #fff;"><i class="fa-solid fa-headset me-2"></i> HUBUNGI KAMI</a>
        </div>
    </div>
</section>

<?php
require_once 'footer.php';
?>
