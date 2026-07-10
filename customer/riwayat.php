<?php
// customer/riwayat.php
// Riwayat rental selesai/batal dan form tulis testimoni

require_once 'header.php';

// 1. PROSES SIMPAN TESTIMONI / REVIEW
if (isset($_POST['kirim_testimoni'])) {
    $rental_id = intval($_POST['rental_id']);
    $rating = intval($_POST['rating']);
    $komentar = escape($_POST['komentar']);

    if (empty($komentar) || $rating < 1 || $rating > 5) {
        $_SESSION['error'] = 'Ulasan komentar dan rating bintang wajib diisi!';
    } else {
        // Ambil nama kendaraan dan ID kendaraan untuk ulasan
        $rental_info = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT r.kendaraan_id, k.nama_kendaraan FROM rental r JOIN kendaraan k ON r.kendaraan_id = k.id WHERE r.id = $rental_id"));
        $nama_mobil = $rental_info['nama_kendaraan'];
        $kendaraan_id = intval($rental_info['kendaraan_id']);
        $komentar_lengkap = "Ulasan [" . $nama_mobil . "]: " . $komentar;

        // Simpan ke testimoni (status default 'Nonaktif' agar disetujui admin dahulu)
        $query_testi = "INSERT INTO testimoni (customer_id, kendaraan_id, nama_customer, rating, komentar, status) 
                        VALUES ($customer_id, $kendaraan_id, '$user_name', $rating, '$komentar_lengkap', 'Nonaktif')";
        
        if (mysqli_query($koneksi, $query_testi)) {
            log_activity($_SESSION['user_id'], 'Post Review', "Mengirim ulasan rating $rating untuk DriveRent");
            $_SESSION['swal_success'] = 'Terima kasih atas ulasan Anda! Testimoni Anda sedang dimoderasi oleh admin.';
            header("Location: riwayat.php");
            exit;
        } else {
            $_SESSION['error'] = 'Gagal menyimpan ulasan Anda.';
        }
    }
}
// 2. AMBIL SEMUA RIWAYAT RENTAL CUSTOMER (Semua Status)
$riwayat_rentals = query("SELECT r.*, k.nama_kendaraan, k.plat_nomor, k.foto, p.status_pembayaran 
                          FROM rental r 
                          JOIN kendaraan k ON r.kendaraan_id = k.id 
                          JOIN pembayaran p ON r.id = p.rental_id 
                          WHERE r.customer_id = $customer_id 
                          ORDER BY r.id DESC");
?>

<div class="card border-0 shadow-sm p-4">
    <h5 class="font-weight-bold mb-4"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i> Riwayat Transaksi Sewa</h5>
    
    <div class="table-responsive">
        <table class="table datatable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Invoice</th>
                    <th>Detail Mobil</th>
                    <th>Tanggal Rental</th>
                    <th>Tanggal Kembali</th>
                    <th>Durasi</th>
                    <th>Total Biaya</th>
                    <th>Status</th>
                    <th style="width: 180px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($riwayat_rentals as $index => $r): ?>
                    <tr>
                        <td><?= $index + 1; ?></td>
                        <td><strong><?= $r['invoice']; ?></strong></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="../assets/img/<?= !empty($r['foto']) && file_exists('../assets/img/'.$r['foto']) ? $r['foto'] : 'default.png'; ?>" class="rounded me-2 border" style="width: 50px; height: 35px; object-fit: contain;">
                                <div>
                                    <h6 class="mb-0 font-weight-bold" style="font-size: 13px;"><?= htmlspecialchars($r['nama_kendaraan']); ?></h6>
                                    <span class="font-monospace text-uppercase" style="font-size: 11px; color: var(--text-muted);"><?= $r['plat_nomor']; ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?= date('d-m-Y', strtotime($r['tanggal_rental'])); ?></td>
                        <td><?= date('d-m-Y', strtotime($r['tanggal_kembali'])); ?></td>
                        <td><?= $r['durasi']; ?> Hari</td>
                        <td><strong><?= rupiah($r['total_harga']); ?></strong></td>
                        <td>
                            <span class="badge-status badge-<?= strtolower($r['status']); ?>"><?= $r['status']; ?></span>
                        </td>
                        <td>
                            <!-- Tombol Cetak Nota -->
                            <a href="../admin/invoice.php?invoice=<?= $r['invoice']; ?>" target="_blank" class="btn btn-sm btn-info text-white" title="Cetak Nota"><i class="fa-solid fa-print"></i></a>

                            <!-- Tombol Tulis Testimoni (Hanya jika rental SELESAI) -->
                            <?php if ($r['status'] == 'Selesai'): ?>
                                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalTesti<?= $r['id']; ?>"><i class="fa-solid fa-pen-nib me-1"></i> Ulas</button>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- MODAL TULIS TESTIMONI -->
                    <?php if ($r['status'] == 'Selesai'): ?>
                        <div class="modal fade" id="modalTesti<?= $r['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content" style="border-radius: var(--radius-lg);">
                                    <div class="modal-header border-0 pb-0">
                                        <h5 class="modal-title font-weight-bold">Tulis Ulasan Perjalanan</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form action="" method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="rental_id" value="<?= $r['id']; ?>">
                                            
                                            <div class="mb-3 text-center">
                                                <p class="text-muted" style="font-size: 13px;">Berikan bintang rating dan komentar ulasan perjalanan Anda bersama <strong><?= htmlspecialchars($r['nama_kendaraan']); ?></strong>.</p>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Beri Rating Bintang</label>
                                                <select name="rating" class="form-select text-warning fw-bold" required>
                                                    <option value="5">⭐⭐⭐⭐⭐ (Sangat Puas)</option>
                                                    <option value="4">⭐⭐⭐⭐ (Puas)</option>
                                                    <option value="3">⭐⭐⭐ (Cukup)</option>
                                                    <option value="2">⭐⭐ (Kurang Puas)</option>
                                                    <option value="1">⭐ (Buruk)</option>
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label" style="font-size: 13px; font-weight: 500;">Ulasan Perjalanan Anda</label>
                                                <textarea name="komentar" class="form-control" rows="4" placeholder="Tuliskan pengalaman berkendara Anda..." required></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0 pt-0">
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="kirim_testimoni" class="btn btn-success">Kirim Ulasan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once 'footer.php';
?>
