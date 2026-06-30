<?php
// aturan.php
// Halaman aturan dan persyaratan rental kendaraan DriveRent

require_once 'header.php';
?>

<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Aturan Rental</li>
        </ol>
    </nav>

    <div class="text-center mb-5">
        <span class="text-primary font-weight-bold" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Syarat & Ketentuan</span>
        <h2 class="mb-0 mt-1 font-weight-bold">Aturan Rental Kendaraan</h2>
        <p class="text-muted mt-2">Mohon baca dan pahami aturan sewa di DriveRent demi kenyamanan dan keselamatan perjalanan Anda.</p>
    </div>

    <div class="row g-4">
        <!-- Kolom 1: Persyaratan Dokumen -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: var(--radius-lg);">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; font-size: 20px;">
                        <i class="fa-solid fa-address-card"></i>
                    </div>
                    <h5 class="mb-0 font-weight-bold text-dark">Persyaratan Dokumen</h5>
                </div>
                <hr class="text-muted opacity-25">
                <ul class="list-unstyled text-muted lh-lg" style="font-size: 14px;">
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> KTP Asli penyewa yang masih berlaku.</li>
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> SIM A Asli penyewa yang masih aktif (wajib untuk lepas kunci).</li>
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> Kartu Keluarga (KK) atau Kartu Identitas Pegawai/Mahasiswa sebagai jaminan tambahan.</li>
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> Akun media sosial aktif untuk verifikasi identitas oleh tim verifikator kami.</li>
                </ul>
            </div>
        </div>

        <!-- Kolom 2: Kebijakan Waktu & Durasi -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: var(--radius-lg);">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; font-size: 20px;">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <h5 class="mb-0 font-weight-bold text-dark">Waktu & Durasi Sewa</h5>
                </div>
                <hr class="text-muted opacity-25">
                <ul class="list-unstyled text-muted lh-lg" style="font-size: 14px;">
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> Minimal durasi sewa kendaraan adalah 24 jam (1 hari).</li>
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> Waktu sewa dihitung sejak serah terima kunci kendaraan dilakukan.</li>
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> Ekstensi perpanjangan sewa wajib dikonfirmasikan ke admin minimal 6 jam sebelum masa sewa berakhir.</li>
                </ul>
            </div>
        </div>

        <!-- Kolom 3: Ketentuan Denda & Terlambat -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: var(--radius-lg);">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; font-size: 20px;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </div>
                    <h5 class="mb-0 font-weight-bold text-dark">Ketentuan Denda Terlambat</h5>
                </div>
                <hr class="text-muted opacity-25">
                <ul class="list-unstyled text-muted lh-lg" style="font-size: 14px;">
                    <li><i class="fa-solid fa-circle-xmark text-danger me-2"></i> Keterlambatan pengembalian dikenakan denda sesuai tarif denda harian masing-masing tipe kendaraan.</li>
                    <li><i class="fa-solid fa-circle-xmark text-danger me-2"></i> Denda dihitung secara akumulatif per hari keterlambatan sejak tanggal kembali yang disepakati.</li>
                    <li><i class="fa-solid fa-circle-xmark text-danger me-2"></i> Keterlambatan lebih dari 3 jam tanpa konfirmasi akan dikenakan denda minimal 1 hari sewa penuh.</li>
                </ul>
            </div>
        </div>

        <!-- Kolom 4: Penggunaan & Asuransi -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: var(--radius-lg);">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; font-size: 20px;">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <h5 class="mb-0 font-weight-bold text-dark">Kebijakan Penggunaan</h5>
                </div>
                <hr class="text-muted opacity-25">
                <ul class="list-unstyled text-muted lh-lg" style="font-size: 14px;">
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> Kendaraan hanya boleh digunakan untuk wilayah dalam negeri dan rute yang wajar.</li>
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> Dilarang keras menggunakan kendaraan untuk balapan, tindak kejahatan, atau membawa barang terlarang.</li>
                    <li><i class="fa-solid fa-circle-check text-primary me-2"></i> Kerusakan fisik ringan/berat akibat kelalaian penyewa sepenuhnya menjadi tanggung jawab penyewa.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
