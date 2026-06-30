<?php
// footer.php
// Footer publik bersama untuk halaman depan DriveRent
?>
    <!-- Footer -->
    <footer class="bg-dark text-light pt-5 pb-3 mt-5">
        <div class="container">
            <div class="row g-4">
                <!-- Col 1: About -->
                <div class="col-lg-4 col-md-6">
                    <h5 class="text-white mb-4 d-flex align-items-center">
                        <i class="fa-solid fa-car-side text-primary me-2"></i> DriveRent
                    </h5>
                    <p class="text-muted" style="font-size: 14px; line-height: 1.8;">
                        DriveRent adalah perusahaan rental kendaraan profesional terpercaya. Kami menyediakan armada mobil berkualitas terbaik dengan harga kompetitif untuk segala keperluan perjalanan Anda.
                    </p>
                    <div class="d-flex gap-3 mt-4">
                        <a href="#" class="btn btn-outline-light btn-sm rounded-circle"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" class="btn btn-outline-light btn-sm rounded-circle"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#" class="btn btn-outline-light btn-sm rounded-circle"><i class="fa-brands fa-youtube"></i></a>
                        <a href="#" class="btn btn-outline-light btn-sm rounded-circle"><i class="fa-brands fa-whatsapp"></i></a>
                    </div>
                </div>

                <!-- Col 2: Quick Links -->
                <div class="col-lg-2 col-md-6">
                    <h5 class="text-white mb-4">Navigasi</h5>
                    <ul class="list-unstyled" style="font-size: 14px; line-height: 2;">
                        <li><a href="index.php" class="text-muted text-decoration-none hover-light">Home</a></li>
                        <li><a href="tentang.php" class="text-muted text-decoration-none hover-light">Tentang Kami</a></li>
                        <li><a href="mobil.php" class="text-muted text-decoration-none hover-light">Daftar Mobil</a></li>
                        <li><a href="promo.php" class="text-muted text-decoration-none hover-light">Promo Aktif</a></li>
                        <li><a href="aturan.php" class="text-muted text-decoration-none hover-light">Aturan Rental</a></li>
                        <li><a href="kontak.php" class="text-muted text-decoration-none hover-light">Hubungi Kami</a></li>
                    </ul>
                </div>

                <!-- Col 3: Persyaratan -->
                <div class="col-lg-3 col-md-6">
                    <h5 class="text-white mb-4">Persyaratan</h5>
                    <ul class="list-unstyled text-muted" style="font-size: 14px; line-height: 2;">
                        <li><i class="fa-solid fa-check text-primary me-2"></i> KTP Asli Penyewa</li>
                        <li><i class="fa-solid fa-check text-primary me-2"></i> SIM A Aktif</li>
                        <li><i class="fa-solid fa-check text-primary me-2"></i> Jaminan / Deposit Kendaraan</li>
                        <li><i class="fa-solid fa-check text-primary me-2"></i> Penggunaan Wilayah DN</li>
                    </ul>
                </div>

                <!-- Col 4: Contact -->
                <div class="col-lg-3 col-md-6">
                    <h5 class="text-white mb-4">Info Kontak</h5>
                    <ul class="list-unstyled text-muted" style="font-size: 14px; line-height: 1.8;">
                        <li class="mb-2 d-flex align-items-start">
                            <i class="fa-solid fa-location-dot text-primary me-3 mt-1"></i>
                            <span>Jl. Jenderal Sudirman No. 123, Kota Pekanbaru, Riau</span>
                        </li>
                        <li class="mb-2 d-flex align-items-center">
                            <i class="fa-solid fa-phone text-primary me-3"></i>
                            <span>(0761) 123456 / 08123456789</span>
                        </li>
                        <li class="mb-2 d-flex align-items-center">
                            <i class="fa-solid fa-envelope text-primary me-3"></i>
                            <span>info@driverent.com</span>
                        </li>
                    </ul>
                </div>
            </div>
            <hr class="border-secondary mt-5 mb-4">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p class="text-muted mb-0" style="font-size: 13px;">&copy; <?= date('Y'); ?> DriveRent. Hak Cipta Dilindungi. UAS Project Pemrograman Web.</p>
                </div>
                <div class="col-md-6 text-center text-md-end mt-3 mt-md-0">
                    <span class="text-muted" style="font-size: 13px;">Dibuat dengan <i class="fa-solid fa-heart text-danger"></i> untuk DriveRent</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- jQuery CDN -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <!-- Main JS -->
    <script src="assets/js/main.js"></script>
</body>
</html>
