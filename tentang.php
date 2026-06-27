<?php
// tentang.php
// Halaman Tentang Kami DriveRent

require_once 'header.php';
?>

<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Tentang Kami</li>
        </ol>
    </nav>

    <!-- Section 1: Profil Perusahaan -->
    <div class="row g-5 align-items-center mb-5">
        <div class="col-lg-6">
            <span class="text-primary font-weight-bold" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Profil Perusahaan</span>
            <h2 class="mb-4 mt-1 font-weight-bold">DriveRent - Mitra Perjalanan Terbaik Anda</h2>
            <p class="text-muted" style="font-size: 15px; line-height: 1.8;">
                DriveRent didirikan dengan satu misi sederhana: memberikan pengalaman rental mobil yang aman, nyaman, dan transparan bagi semua kalangan. Sejak awal berdiri, kami terus berkomitmen meningkatkan kualitas pelayanan dan meremajakan armada kendaraan demi kepuasan berkendara Anda.
            </p>
            <p class="text-muted" style="font-size: 15px; line-height: 1.8;">
                Kami menyediakan berbagai pilihan paket rental, mulai dari sewa harian lepas kunci, sewa dengan sopir profesional, hingga penyewaan jangka panjang untuk operasional perusahaan. Dengan puluhan armada terawat, kami siap mengantarkan Anda ke destinasi tujuan dengan aman.
            </p>
        </div>
        <div class="col-lg-6">
            <div class="card bg-white border-0 shadow-sm p-4 text-center position-relative overflow-hidden" style="border-radius: var(--radius-lg);">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-4" style="width: 80px; height: 80px; font-size: 36px;">
                    <i class="fa-solid fa-car-side"></i>
                </div>
                <h4 class="font-weight-bold">Armada Modern & Terawat</h4>
                <p class="text-muted mb-4 px-3">Semua unit kami dibersihkan dengan disinfektan sebelum diserahkan ke pelanggan dan selalu diperiksa kelayakannya secara terperinci.</p>
                <div class="d-flex justify-content-around border-top pt-4">
                    <div>
                        <h4 class="text-primary font-weight-bold mb-0">150+</h4>
                        <span class="text-muted" style="font-size: 13px;">Unit Mobil</span>
                    </div>
                    <div>
                        <h4 class="text-primary font-weight-bold mb-0">24/7</h4>
                        <span class="text-muted" style="font-size: 13px;">Dukungan Cs</span>
                    </div>
                    <div>
                        <h4 class="text-primary font-weight-bold mb-0">100%</h4>
                        <span class="text-muted" style="font-size: 13px;">Kepuasan</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 2: Visi & Misi -->
    <div class="row g-4 mb-5">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: var(--radius-lg); background: white;">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; font-size: 20px;">
                        <i class="fa-solid fa-eye"></i>
                    </div>
                    <h4 class="mb-0 font-weight-bold">Visi Kami</h4>
                </div>
                <p class="text-muted mb-0" style="font-size: 14px; line-height: 1.7;">
                    Menjadi perusahaan penyedia jasa transportasi rental kendaraan nomor satu di Indonesia yang terdepan dalam hal inovasi teknologi pelayanan, keselamatan, dan kepuasan pelanggan.
                </p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: var(--radius-lg); background: white;">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; font-size: 20px; background-color: var(--success) !important;">
                        <i class="fa-solid fa-bullseye"></i>
                    </div>
                    <h4 class="mb-0 font-weight-bold">Misi Kami</h4>
                </div>
                <ul class="text-muted mb-0 ps-3" style="font-size: 14px; line-height: 1.8;">
                    <li>Menyediakan armada mobil keluaran terbaru yang aman, bersih, dan laik jalan.</li>
                    <li>Memberikan tarif sewa yang terjangkau dan transparan bagi semua segmen pasar.</li>
                    <li>Melayani pelanggan dengan ramah, responsif, dan profesional selama 24 jam penuh.</li>
                    <li>Membangun sistem pemesanan online yang praktis dan mudah diakses kapan saja.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
