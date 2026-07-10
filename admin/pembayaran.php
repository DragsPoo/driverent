<?php
// admin/pembayaran.php
// Verifikasi Bukti Pembayaran Customer - Admin & Staff Access

require_once '../config/koneksi.php';

// 1. UPDATE STATUS PEMBAYARAN
if (isset($_POST['update_pembayaran'])) {
    $pembayaran_id = intval($_POST['pembayaran_id']);
    $status_bayar = escape($_POST['status_pembayaran']);

    // Ambil detail pembayaran saat ini
    $pay_curr = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pembayaran WHERE id = $pembayaran_id"));
    if ($pay_curr) {
        $rental_id = $pay_curr['rental_id'];
        $invoice = $pay_curr['invoice'];

        mysqli_begin_transaction($koneksi);
        try {
            // Update status pembayaran
            $tgl_sekarang = date('Y-m-d H:i:s');
            mysqli_query($koneksi, "UPDATE pembayaran SET status_pembayaran = '$status_bayar', tanggal_bayar = '$tgl_sekarang' WHERE id = $pembayaran_id");

            // Jika status dirubah menjadi Lunas, otomatis ubah status rental ke 'Diproses'
            if ($status_bayar == 'Lunas') {
                mysqli_query($koneksi, "UPDATE rental SET status = 'Diproses' WHERE id = $rental_id");
            } elseif ($status_bayar == 'Dikembalikan') {
                // Jika status pembayaran dikembalikan (Refund), ubah status rental ke 'Batal' dan kembalikan mobil ke 'Tersedia'
                $rent_det = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT kendaraan_id FROM rental WHERE id = $rental_id"));
                if ($rent_det) {
                    $kendaraan_id = $rent_det['kendaraan_id'];
                    mysqli_query($koneksi, "UPDATE rental SET status = 'Batal' WHERE id = $rental_id");
                    mysqli_query($koneksi, "UPDATE kendaraan SET status = 'Tersedia' WHERE id = $kendaraan_id");
                }
            }

            mysqli_commit($koneksi);
            log_activity($_SESSION['user_id'], 'Verify Payment', "Verifikasi pembayaran untuk invoice $invoice menjadi: $status_bayar");
            $_SESSION['swal_success'] = 'Status pembayaran berhasil dikonfirmasi!';
            header("Location: pembayaran.php");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $_SESSION['error'] = 'Terjadi kesalahan saat memverifikasi pembayaran.';
        }
    }
}

// 2. AMBIL SEMUA DATA PEMBAYARAN
$payments = query("SELECT p.*, c.nama as nama_customer, r.status as status_rental 
                   FROM pembayaran p 
                   JOIN customers c ON p.customer_id = c.id 
                   JOIN rental r ON p.rental_id = r.id 
                   ORDER BY p.id DESC");

// Sekarang kita sertakan header.php untuk merender HTML & Navigasi
require_once 'header.php';
?>

<div class="card border-0 shadow-sm p-4">
    <div class="table-responsive">
        <table class="table datatable">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Total Tagihan</th>
                    <th>Metode</th>
                    <th>Tgl Bayar</th>
                    <th>Bukti Transfer</th>
                    <th>Status Bayar</th>
                    <th class="no-print" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($payments as $p): ?>
                    <tr>
                        <td><strong><?= $p['invoice']; ?></strong></td>
                        <td><?= htmlspecialchars($p['nama_customer']); ?></td>
                        <td><strong class="text-primary"><?= rupiah($p['total_bayar']); ?></strong></td>
                        <td><span class="badge bg-secondary"><?= $p['metode_pembayaran']; ?></span></td>
                        <td><?= $p['tanggal_bayar'] ? date('d-m-Y H:i', strtotime($p['tanggal_bayar'])) : '-'; ?></td>
                        <td>
                            <?php if (!empty($p['bukti_pembayaran']) && file_exists("../assets/img/bukti/" . $p['bukti_pembayaran'])): ?>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalBukti<?= $p['id']; ?>">
                                    <i class="fa-solid fa-image me-1"></i> Lihat Bukti
                                </button>
                            <?php else: ?>
                                <span class="text-muted" style="font-size: 13px;">Belum Diunggah</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['status_pembayaran'] == 'Lunas'): ?>
                                <span class="badge bg-success-subtle text-success border border-success px-3 py-2" style="border-radius: 50px; font-size: 11px;">Lunas</span>
                            <?php elseif ($p['status_pembayaran'] == 'DP'): ?>
                                <span class="badge bg-warning-subtle text-warning border border-warning px-3 py-2" style="border-radius: 50px; font-size: 11px;">DP</span>
                            <?php elseif ($p['status_pembayaran'] == 'Dikembalikan'): ?>
                                <span class="badge bg-info-subtle text-info border border-info px-3 py-2" style="border-radius: 50px; font-size: 11px;">Dikembalikan</span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-2" style="border-radius: 50px; font-size: 11px;">Belum Bayar</span>
                            <?php endif; ?>
                        </td>
                        <td class="no-print">
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalVerifikasi<?= $p['id']; ?>">
                                <i class="fa-solid fa-circle-check me-1"></i> Verifikasi
                            </button>
                        </td>
                    </tr>

                    <!-- MODAL LIHAT BUKTI -->
                    <?php if (!empty($p['bukti_pembayaran'])): ?>
                        <div class="modal fade" id="modalBukti<?= $p['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content" style="border-radius: var(--radius-lg);">
                                    <div class="modal-header border-0 pb-0">
                                        <h5 class="modal-title font-weight-bold">Bukti Transfer - <?= $p['invoice']; ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body text-center">
                                        <img src="../assets/img/bukti/<?= $p['bukti_pembayaran']; ?>" class="img-fluid rounded" style="max-height: 450px;" alt="Bukti Transfer">
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- MODAL VERIFIKASI PEMBAYARAN -->
                    <div class="modal fade" id="modalVerifikasi<?= $p['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content" style="border-radius: var(--radius-lg);">
                                <div class="modal-header border-0 pb-0">
                                    <h5 class="modal-title font-weight-bold">Konfirmasi Status Pembayaran</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="" method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="pembayaran_id" value="<?= $p['id']; ?>">
                                        <div class="mb-3">
                                            <p class="text-muted" style="font-size: 13px;">Ubah status pembayaran untuk tagihan invoice <strong><?= $p['invoice']; ?></strong> sebesar <strong><?= rupiah($p['total_bayar']); ?></strong>.</p>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" style="font-size: 13px; font-weight: 500;">Status Pembayaran</label>
                                            <select name="status_pembayaran" class="form-select" required>
                                                <option value="Belum bayar" <?= ($p['status_pembayaran'] == 'Belum bayar') ? 'selected' : ''; ?>>Belum Bayar</option>
                                                <option value="DP" <?= ($p['status_pembayaran'] == 'DP') ? 'selected' : ''; ?>>DP (Uang Muka)</option>
                                                <option value="Lunas" <?= ($p['status_pembayaran'] == 'Lunas') ? 'selected' : ''; ?>>Lunas (Pembayaran Penuh)</option>
                                                <option value="Dikembalikan" <?= ($p['status_pembayaran'] == 'Dikembalikan') ? 'selected' : ''; ?>>Dikembalikan (Refund)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="update_pembayaran" class="btn btn-primary">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once 'footer.php';
?>
