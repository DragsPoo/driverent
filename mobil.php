<?php
// mobil.php
// Halaman Daftar Mobil / Katalog Armada

require_once 'header.php';

// Ambil data kategori untuk dropdown filter
$query_kat = "SELECT * FROM kategori";
$result_kat = mysqli_query($koneksi, $query_kat);

// Inisialisasi filter dari GET request
$search = isset($_GET['search']) ? escape($_GET['search']) : '';
$kategori_id = isset($_GET['kategori']) ? escape($_GET['kategori']) : '';
$transmisi = isset($_GET['transmisi']) ? escape($_GET['transmisi']) : '';
$status = isset($_GET['status']) ? escape($_GET['status']) : '';
$harga_max = isset($_GET['harga']) ? escape($_GET['harga']) : '';

// Bangun query SQL berdasarkan filter yang aktif
$sql = "SELECT k.*, cat.nama_kategori FROM kendaraan k 
        JOIN kategori cat ON k.kategori_id = cat.id 
        WHERE 1=1";

if (!empty($search)) {
    $sql .= " AND (k.nama_kendaraan LIKE '%$search%' OR k.merk LIKE '%$search%')";
}

if (!empty($kategori_id)) {
    $sql .= " AND k.kategori_id = '$kategori_id'";
}

if (!empty($transmisi)) {
    $sql .= " AND k.transmisi = '$transmisi'";
}

if (!empty($status)) {
    $sql .= " AND k.status = '$status'";
}

if (!empty($harga_max)) {
    $sql .= " AND k.harga <= '$harga_max'";
}

$sql .= " ORDER BY k.id DESC";

// PAGINATION LOGIC
$limit = 9; // 9 mobil per halaman agar grid 3-kolom seimbang
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Ambil total data untuk pencarian halaman
$total_result = mysqli_query($koneksi, $sql);
$total_records = mysqli_num_rows($total_result);
$total_pages = ceil($total_records / $limit);

// Jalankan query SQL terpaginasi
$sql_paginated = $sql . " LIMIT $limit OFFSET $offset";
$result_mobil = mysqli_query($koneksi, $sql_paginated);
?>

<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Daftar Kendaraan</li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Sidebar Filter (3 Kolom) -->
        <div class="col-lg-3">
            <div class="card p-3 border-0 shadow-sm" style="border-radius: var(--radius-lg); position: sticky; top: 110px; z-index: 10;">
                <h6 class="mb-3 font-weight-bold"><i class="fa-solid fa-sliders text-primary me-2"></i> Filter Pencarian</h6>
                <form action="mobil.php" method="GET">
                    <!-- Cari Nama Mobil -->
                    <div class="mb-2">
                        <label class="form-label text-muted" style="font-size: 12px; font-weight: 500;">Cari Mobil</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0 py-1"><i class="fa-solid fa-magnifying-glass" style="font-size: 12px;"></i></span>
                            <input type="text" name="search" class="form-control border-start-0 py-1" style="font-size: 13px;" placeholder="Nama / merk mobil..." value="<?= htmlspecialchars($search); ?>">
                        </div>
                    </div>

                    <!-- Kategori -->
                    <div class="mb-2">
                        <label class="form-label text-muted" style="font-size: 12px; font-weight: 500;">Kategori</label>
                        <select name="kategori" class="form-select py-1" style="font-size: 13px;">
                            <option value="">Semua Kategori</option>
                            <?php 
                            mysqli_data_seek($result_kat, 0); // reset pointer
                            while($kat = mysqli_fetch_assoc($result_kat)): 
                            ?>
                                <option value="<?= $kat['id']; ?>" <?= ($kategori_id == $kat['id']) ? 'selected' : ''; ?>><?= $kat['nama_kategori']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Transmisi -->
                    <div class="mb-2">
                        <label class="form-label text-muted" style="font-size: 12px; font-weight: 500;">Transmisi</label>
                        <select name="transmisi" class="form-select py-1" style="font-size: 13px;">
                            <option value="">Semua Transmisi</option>
                            <option value="Manual" <?= ($transmisi == 'Manual') ? 'selected' : ''; ?>>Manual</option>
                            <option value="Automatic" <?= ($transmisi == 'Automatic') ? 'selected' : ''; ?>>Automatic</option>
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="mb-2">
                        <label class="form-label text-muted" style="font-size: 12px; font-weight: 500;">Status</label>
                        <select name="status" class="form-select py-1" style="font-size: 13px;">
                            <option value="">Semua Status</option>
                            <option value="Tersedia" <?= ($status == 'Tersedia') ? 'selected' : ''; ?>>Tersedia</option>
                            <option value="Disewa" <?= ($status == 'Disewa') ? 'selected' : ''; ?>>Disewa</option>
                            <option value="Maintenance" <?= ($status == 'Maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                        </select>
                    </div>

                    <!-- Harga Maksimal -->
                    <div class="mb-3">
                        <label class="form-label text-muted" style="font-size: 12px; font-weight: 500;">Harga Maksimal / Hari</label>
                        <select name="harga" class="form-select py-1" style="font-size: 13px;">
                            <option value="">Semua Harga</option>
                            <option value="300000" <?= ($harga_max == '300000') ? 'selected' : ''; ?>>< Rp 300.000</option>
                            <option value="500000" <?= ($harga_max == '500000') ? 'selected' : ''; ?>>< Rp 500.000</option>
                            <option value="800000" <?= ($harga_max == '800000') ? 'selected' : ''; ?>>< Rp 800.000</option>
                            <option value="1200000" <?= ($harga_max == '1200000') ? 'selected' : ''; ?>>< Rp 1.200.000</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mb-2 py-1.5" style="font-size: 13px;"><i class="fa-solid fa-filter me-2"></i> FILTER</button>
                    <a href="mobil.php" class="btn btn-light w-100 py-1.5 text-secondary border" style="font-size: 13px;"><i class="fa-solid fa-arrows-rotate me-2"></i> RESET</a>
                </form>
            </div>
        </div>

        <!-- Grid Daftar Mobil (9 Kolom) -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 font-weight-bold">Armada Tersedia (<?= $total_records; ?> Mobil)</h4>
            </div>

            <div class="row g-4">
                <?php if (mysqli_num_rows($result_mobil) > 0): ?>
                    <?php while($mobil = mysqli_fetch_assoc($result_mobil)): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card card-hover h-100">
                                <!-- Foto mobil -->
                                <div class="bg-light-wrapper">
                                    <img src="assets/img/<?= !empty($mobil['foto']) ? $mobil['foto'] : 'default.png'; ?>" alt="<?= $mobil['nama_kendaraan']; ?>">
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
                                            <?php if ($mobil['status'] == 'Tersedia'): ?>
                                                <span class="badge-status badge-tersedia d-inline-block">Tersedia</span>
                                            <?php elseif ($mobil['status'] == 'Disewa'): ?>
                                                <span class="badge-status badge-disewa d-inline-block">Disewa</span>
                                            <?php elseif ($mobil['status'] == 'Maintenance'): ?>
                                                <span class="badge-status badge-maintenance d-inline-block">Maintenance</span>
                                            <?php else: ?>
                                                <span class="badge-status badge-nonaktif d-inline-block">Nonaktif</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-auto d-flex justify-content-between align-items-center pt-2.5 border-top border-light-subtle">
                                        <div>
                                            <span class="text-muted d-block" style="font-size: 11px;">Tarif Sewa</span>
                                            <strong class="text-primary font-weight-bold" style="font-size: 16px;"><?= rupiah($mobil['harga']); ?></strong><span class="text-muted" style="font-size: 11px;">/hari</span>
                                        </div>
                                        <a href="detail.php?id=<?= $mobil['id']; ?>" class="btn btn-primary px-3 btn-sm" style="border-radius: var(--radius-md);"><i class="fa-solid fa-circle-info me-1"></i> DETAIL</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <div class="mb-3 text-muted" style="font-size: 48px;"><i class="fa-regular fa-face-frown"></i></div>
                        <h5 class="text-dark font-weight-bold">Armada tidak ditemukan</h5>
                        <p class="text-muted">Silakan atur kembali kriteria filter pencarian Anda.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- PAGINATION NAVIGATION -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-5">
                    <ul class="pagination justify-content-center">
                        <!-- Tombol Sebelumnya -->
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        
                        <!-- Angka Halaman -->
                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?= ($page == $i) ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?= $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <!-- Tombol Selanjutnya -->
                        <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
