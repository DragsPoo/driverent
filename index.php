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

// 4. Ambil data testimoni aktif
$query_testi = "SELECT * FROM testimoni WHERE status = 'Aktif' ORDER BY created_at DESC LIMIT 3";
$result_testi = mysqli_query($koneksi, $query_testi);
?>

<!-- 1. Hero Banner Carousel -->
<section class="hero-section p-0">
    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000">
        <div class="carousel-indicators" style="bottom: 20px; z-index: 10;">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>
        <div class="carousel-inner">
            <!-- Slide 1 -->
            <div class="carousel-item active" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
                <div class="container" style="padding: 120px 0 100px 0;">
                    <div class="row align-items-center">
                        <div class="col-lg-6 mb-5 mb-lg-0 text-start">
                            <span class="badge bg-primary-subtle text-primary mb-3 px-3 py-2 font-weight-bold" style="font-size: 11px; border-radius: 50px; text-transform: uppercase; letter-spacing: 1px;">Sewa Lepas Kunci</span>
                            <h1 class="text-white font-weight-bold mb-3" style="font-size: 3.2rem; line-height: 1.25; font-family: 'Poppins', sans-serif;">
                                Rental Mobil Premium <br><span class="text-primary">di Kota Anda</span>
                            </h1>
                            <p class="lead text-white-50 mb-4" style="max-width: 480px; font-size: 15px; line-height: 1.7;">
                                Temukan kenyamanan berkendara sejati dengan armada mobil MPV, SUV, & Sedan premium terbaik. Bersih, wangi, terawat, dan siap mengantar perjalanan Anda.
                            </p>
                            <a href="mobil.php" class="btn btn-primary btn-lg px-4 py-3" style="font-size: 15px; border-radius: var(--radius-md);"><i class="fa-solid fa-car me-2"></i> JELAJAHI ARMADA</a>
                        </div>
                        <div class="col-lg-6 text-center text-lg-end position-relative">
                            <div class="position-absolute top-50 start-50 translate-middle w-100 h-100 bg-primary rounded-circle opacity-25" style="filter: blur(80px); z-index: 1;"></div>
                            <img src="assets/img/hero_car.png" class="img-fluid position-relative hero-car-img animate-float" alt="DriveRent Premium SUV" style="z-index: 2; max-height: 350px;">
                        </div>
                    </div>
                </div>
            </div>
            <!-- Slide 2 -->
            <div class="carousel-item" style="background: linear-gradient(135deg, #1e1b4b 0%, #0f0728 100%);">
                <div class="container" style="padding: 120px 0 100px 0;">
                    <div class="row align-items-center">
                        <div class="col-lg-6 mb-5 mb-lg-0 text-start">
                            <span class="badge bg-danger-subtle text-danger mb-3 px-3 py-2 font-weight-bold" style="font-size: 11px; border-radius: 50px; text-transform: uppercase; letter-spacing: 1px;">Hemat & Efisien</span>
                            <h1 class="text-white font-weight-bold mb-3" style="font-size: 3.2rem; line-height: 1.25; font-family: 'Poppins', sans-serif;">
                                Nikmati Promo Seru <br><span class="text-danger">Diskon Hingga 20%</span>
                            </h1>
                            <p class="lead text-white-50 mb-4" style="max-width: 480px; font-size: 15px; line-height: 1.7;">
                                Sewa hemat tanpa ribet! Gunakan voucher promo aktif kami sekarang dan nikmati liburan keluarga impian dengan armada SUV tangguh atau Hatchback lincah.
                            </p>
                            <a href="promo.php" class="btn btn-danger btn-lg px-4 py-3" style="font-size: 15px; border-radius: var(--radius-md);"><i class="fa-solid fa-tags me-2"></i> LIHAT PROMO</a>
                        </div>
                        <div class="col-lg-6 text-center text-lg-end position-relative">
                            <div class="position-absolute top-50 start-50 translate-middle w-100 h-100 bg-danger rounded-circle opacity-25" style="filter: blur(80px); z-index: 1;"></div>
                            <img src="assets/img/pajero_car_new_1782548043616.png" class="img-fluid position-relative hero-car-img" alt="DriveRent SUV" style="z-index: 2; max-height: 280px; border-radius: var(--radius-lg);">
                        </div>
                    </div>
                </div>
            </div>
            <!-- Slide 3 -->
            <div class="carousel-item" style="background: linear-gradient(135deg, #064e3b 0%, #022c22 100%);">
                <div class="container" style="padding: 120px 0 100px 0;">
                    <div class="row align-items-center">
                        <div class="col-lg-6 mb-5 mb-lg-0 text-start">
                            <span class="badge bg-success-subtle text-success mb-3 px-3 py-2 font-weight-bold" style="font-size: 11px; border-radius: 50px; text-transform: uppercase; letter-spacing: 1px;">Sporty & Elegan</span>
                            <h1 class="text-white font-weight-bold mb-3" style="font-size: 3.2rem; line-height: 1.25; font-family: 'Poppins', sans-serif;">
                                Performa Maksimal <br><span class="text-success">Dengan Sedan Civic</span>
                            </h1>
                            <p class="lead text-white-50 mb-4" style="max-width: 480px; font-size: 15px; line-height: 1.7;">
                                Rasakan performa mesin turbo dengan sewa lepas kunci Honda Civic RS. Menunjang penampilan profesional Anda di setiap pertemuan bisnis krusial.
                            </p>
                            <a href="mobil.php" class="btn btn-success btn-lg px-4 py-3" style="font-size: 15px; border-radius: var(--radius-md);"><i class="fa-solid fa-key me-2"></i> SEWA SEKARANG</a>
                        </div>
                        <div class="col-lg-6 text-center text-lg-end position-relative">
                            <div class="position-absolute top-50 start-50 translate-middle w-100 h-100 bg-success rounded-circle opacity-25" style="filter: blur(80px); z-index: 1;"></div>
                            <img src="assets/img/civic_car_1782547046490.png" class="img-fluid position-relative hero-car-img" alt="DriveRent Sedan" style="z-index: 2; max-height: 280px; border-radius: var(--radius-lg);">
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

<!-- 2. Search Kendaraan -->
<div class="container">
    <div class="search-box" style="position: relative; margin-top: -50px; z-index: 20;">
        <form action="mobil.php" method="GET">
            <h5 class="mb-4 text-dark font-weight-bold"><i class="fa-solid fa-magnifying-glass text-primary me-2"></i> CARI KENDARAAN</h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label text-muted" style="font-size: 13px; font-weight: 500;">Pilih Kategori</label>
                    <select name="kategori" class="form-select border-light-subtle bg-light-subtle py-2">
                        <option value="">Semua Kategori</option>
                        <?php while($kat = mysqli_fetch_assoc($result_kat)): ?>
                            <option value="<?= $kat['id']; ?>"><?= $kat['nama_kategori']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-muted" style="font-size: 13px; font-weight: 500;">Transmisi</label>
                    <select name="transmisi" class="form-select border-light-subtle bg-light-subtle py-2">
                        <option value="">Semua Transmisi</option>
                        <option value="Manual">Manual</option>
                        <option value="Automatic">Automatic</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-muted" style="font-size: 13px; font-weight: 500;">Harga Maksimal</label>
                    <select name="harga" class="form-select border-light-subtle bg-light-subtle py-2">
                        <option value="">Semua Harga</option>
                        <option value="300000">< Rp 300.000 / Hari</option>
                        <option value="500000">< Rp 500.000 / Hari</option>
                        <option value="800000">< Rp 800.000 / Hari</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 py-2 font-weight-bold"><i class="fa-solid fa-magnifying-glass me-2"></i> CARI SEKARANG</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 3. Statistik Section -->
<section class="py-5 mt-5">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-users"></i></div>
                    <h3>500+</h3>
                    <p class="text-muted mb-0">Pelanggan Puas</p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-car"></i></div>
                    <h3>150+</h3>
                    <p class="text-muted mb-0">Armada Mobil</p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-handshake"></i></div>
                    <h3>1000+</h3>
                    <p class="text-muted mb-0">Transaksi Rental</p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card">
                    <div class="icon-wrapper"><i class="fa-solid fa-award"></i></div>
                    <h3>10+</h3>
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
            <div id="carsCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="false">
                <div class="carousel-inner">
                    <?php foreach ($chunks as $index => $chunk): ?>
                        <div class="carousel-item <?= $index === 0 ? 'active' : ''; ?>">
                            <div class="row g-4 justify-content-center">
                                <?php foreach ($chunk as $mobil): ?>
                                    <div class="col-lg-3 col-md-6">
                                        <div class="card card-hover h-100">
                                            <!-- Foto mobil -->
                                            <div class="p-3 bg-light" style="border-radius: var(--radius-lg) var(--radius-lg) 0 0; text-align: center; height: 160px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                                <img src="assets/img/<?= $mobil['foto'] != 'default.png' && file_exists('assets/img/'.$mobil['foto']) ? $mobil['foto'] : 'default.png'; ?>" class="img-fluid" style="max-height: 120px;" alt="<?= $mobil['nama_kendaraan']; ?>">
                                            </div>
                                            <div class="card-body d-flex flex-column p-4">
                                                <span class="badge bg-primary-subtle text-primary mb-2 align-self-start px-3 py-2" style="font-size: 11px; font-weight: 600; border-radius: 50px;">
                                                    <?= $mobil['nama_kategori']; ?>
                                                </span>
                                                <h5 class="card-title mb-1"><?= $mobil['nama_kendaraan']; ?></h5>
                                                <p class="text-muted mb-3" style="font-size: 13px;"><?= $mobil['merk']; ?> - <?= $mobil['tahun']; ?></p>
                                                
                                                <div class="row g-2 mb-4 text-muted" style="font-size: 12px; font-weight: 500;">
                                                    <div class="col-6"><i class="fa-solid fa-gears text-primary me-2"></i><?= $mobil['transmisi']; ?></div>
                                                    <div class="col-6"><i class="fa-solid fa-users text-primary me-2"></i><?= $mobil['kapasitas']; ?> Kursi</div>
                                                    <div class="col-6"><i class="fa-solid fa-gas-pump text-primary me-2"></i><?= $mobil['bahan_bakar']; ?></div>
                                                    <div class="col-6">
                                                        <span class="badge-status badge-tersedia d-inline-block">Tersedia</span>
                                                    </div>
                                                </div>
                                                
                                                <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top border-light-subtle">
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

<?php
require_once 'footer.php';
?>
