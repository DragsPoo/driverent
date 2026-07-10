<?php
// customer/testimoni.php
// Halaman Tulis Testimoni bagi Customer DriveRent

require_once '../config/koneksi.php';

// Proteksi halaman: Cek login & role (Customer = 3)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 3) {
    $_SESSION['error'] = 'Anda harus login terlebih dahulu!';
    header("Location: ../login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];
$user_name = $_SESSION['nama'];
$error = '';

// Proses Edit / Update Testimoni Mode
$edit_mode = false;
$edit_id = 0;
$edit_rating = 5;
$edit_komentar = '';
$edit_kendaraan_id = NULL;

if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    // Pastikan testimonial milik customer yang sedang login
    $check_testi = mysqli_query($koneksi, "SELECT * FROM testimoni WHERE id = $edit_id AND customer_id = $customer_id");
    if (mysqli_num_rows($check_testi) === 1) {
        $testi_data = mysqli_fetch_assoc($check_testi);
        $edit_rating = $testi_data['rating'];
        $edit_komentar = $testi_data['komentar'];
        $edit_kendaraan_id = $testi_data['kendaraan_id'];
        $edit_mode = true;
    }
}

// Proses Kirim Testimoni Baru
if (isset($_POST['submit_testi'])) {
    $rating = intval($_POST['rating']);
    $komentar = escape($_POST['komentar']);
    $kendaraan_id = !empty($_POST['kendaraan_id']) ? intval($_POST['kendaraan_id']) : "NULL";

    if ($rating < 1 || $rating > 5 || empty($komentar)) {
        $error = 'Rating dan komentar wajib diisi dengan benar!';
    } else {
        // Simpan ke database dengan status Nonaktif (butuh persetujuan admin)
        $query_insert = "INSERT INTO testimoni (customer_id, kendaraan_id, nama_customer, rating, komentar, status) 
                         VALUES ($customer_id, $kendaraan_id, '$user_name', $rating, '$komentar', 'Nonaktif')";
        
        if (mysqli_query($koneksi, $query_insert)) {
            log_activity($_SESSION['user_id'], 'Submit Testimoni', 'Mengirim ulasan testimoni baru.');
            $_SESSION['swal_success'] = 'Ulasan Anda berhasil dikirim! Testimoni akan dipublikasikan setelah diverifikasi oleh Admin.';
            header("Location: testimoni.php");
            exit;
        } else {
            $error = 'Terjadi kesalahan sistem, gagal mengirim ulasan.';
        }
    }
}

// Proses Update Testimoni
if (isset($_POST['update_testi'])) {
    $testi_id = intval($_POST['testi_id']);
    $rating = intval($_POST['rating']);
    $komentar = escape($_POST['komentar']);
    $kendaraan_id = !empty($_POST['kendaraan_id']) ? intval($_POST['kendaraan_id']) : "NULL";

    if ($rating < 1 || $rating > 5 || empty($komentar)) {
        $error = 'Rating dan komentar wajib diisi dengan benar!';
        $edit_mode = true;
        $edit_id = $testi_id;
        $edit_rating = $rating;
        $edit_komentar = $komentar;
        $edit_kendaraan_id = $kendaraan_id === 'NULL' ? NULL : $kendaraan_id;
    } else {
        // Update database dan kembalikan status ke Nonaktif untuk verifikasi ulang admin
        $query_update = "UPDATE testimoni SET 
                            rating = $rating, 
                            komentar = '$komentar', 
                            kendaraan_id = $kendaraan_id,
                            status = 'Nonaktif' 
                         WHERE id = $testi_id AND customer_id = $customer_id";
        
        if (mysqli_query($koneksi, $query_update)) {
            log_activity($_SESSION['user_id'], 'Edit Testimoni', "Memperbarui ulasan testimoni ID $testi_id.");
            $_SESSION['swal_success'] = 'Ulasan Anda berhasil diperbarui! Mohon tunggu verifikasi admin kembali.';
            header("Location: testimoni.php");
            exit;
        } else {
            $error = 'Terjadi kesalahan sistem, gagal memperbarui ulasan.';
            $edit_mode = true;
            $edit_id = $testi_id;
        }
    }
}

// Ambil daftar mobil yang pernah disewa oleh customer ini
$rented_vehicles = query("SELECT DISTINCT k.id, k.nama_kendaraan FROM rental r JOIN kendaraan k ON r.kendaraan_id = k.id WHERE r.customer_id = $customer_id");

// Ambil riwayat testimoni customer ini (join kendaraan untuk mengambil nama mobil yang diulas)
$my_testimonis = query("SELECT t.*, k.nama_kendaraan FROM testimoni t LEFT JOIN kendaraan k ON t.kendaraan_id = k.id WHERE t.customer_id = $customer_id ORDER BY t.id DESC");

// Sekarang kita sertakan header.php untuk merender HTML & Navigasi
require_once 'header.php';
?>

<div class="row g-4">
    <!-- Panel Kiri: Form Kirim Testimoni -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm p-4 <?= $edit_mode ? 'border border-primary bg-primary-subtle bg-opacity-10' : ''; ?>" id="form-testimoni">
            <h5 class="font-weight-bold mb-3 text-primary">
                <i class="fa-solid fa-pen-to-square me-2"></i> <?= $edit_mode ? 'Edit Ulasan Anda' : 'Tulis Ulasan Anda'; ?>
                <?php if ($edit_mode): ?>
                    <span class="badge bg-primary ms-2" style="font-size: 10px; vertical-align: middle;">Mode Edit</span>
                <?php endif; ?>
            </h5>
            <p class="text-muted" style="font-size: 13px; line-height: 1.6;">Bagikan pengalaman Anda selama menggunakan armada dan layanan kami. Ulasan Anda sangat berarti bagi pengembangan kualitas pelayanan DriveRent.</p>
            <hr class="text-muted opacity-25 my-3">
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: var(--radius-md); font-size: 13px;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <?php if ($edit_mode): ?>
                    <input type="hidden" name="testi_id" value="<?= $edit_id; ?>">
                <?php endif; ?>
                
                <div class="mb-3">
                    <label class="form-label font-weight-bold" style="font-size: 13px; color: #475569;">Pilih Mobil yang Diulas</label>
                    <select name="kendaraan_id" class="form-select border-light-subtle" style="font-size: 14px; padding: 10px 12px; border-radius: 8px;">
                        <option value="">Umum (Layanan / Perusahaan)</option>
                        <?php foreach ($rented_vehicles as $v): ?>
                            <option value="<?= $v['id']; ?>" <?= ($edit_kendaraan_id == $v['id']) ? 'selected' : ''; ?>><?= htmlspecialchars($v['nama_kendaraan']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label font-weight-bold" style="font-size: 13px; color: #475569;">Berikan Rating Bintang</label>
                    <select name="rating" class="form-select border-light-subtle" required style="font-size: 14px; padding: 10px 12px; border-radius: 8px;">
                        <option value="5" <?= ($edit_rating == 5) ? 'selected' : ''; ?>>⭐⭐⭐⭐⭐ (5 - Sangat Puas)</option>
                        <option value="4" <?= ($edit_rating == 4) ? 'selected' : ''; ?>>⭐⭐⭐⭐ (4 - Puas)</option>
                        <option value="3" <?= ($edit_rating == 3) ? 'selected' : ''; ?>>⭐⭐⭐ (3 - Cukup Puas)</option>
                        <option value="2" <?= ($edit_rating == 2) ? 'selected' : ''; ?>>⭐⭐ (2 - Kurang Puas)</option>
                        <option value="1" <?= ($edit_rating == 1) ? 'selected' : ''; ?>>⭐ (1 - Kecewa)</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="form-label font-weight-bold" style="font-size: 13px; color: #475569;">Komentar / Ulasan</label>
                    <textarea name="komentar" class="form-control border-light-subtle" rows="5" placeholder="Tuliskan ulasan jujur Anda..." required style="font-size: 13px; border-radius: 8px;"><?= htmlspecialchars($edit_komentar); ?></textarea>
                </div>

                <?php if ($edit_mode): ?>
                    <div class="d-flex gap-2">
                        <a href="testimoni.php" class="btn btn-light w-50 py-2.5 font-weight-bold" style="border-radius: 8px;">BATAL</a>
                        <button type="submit" name="update_testi" class="btn btn-primary w-50 py-2.5 font-weight-bold" style="border-radius: 8px;"><i class="fa-solid fa-save me-2"></i> UPDATE</button>
                    </div>
                <?php else: ?>
                    <button type="submit" name="submit_testi" class="btn btn-primary w-100 py-2.5 font-weight-bold" style="border-radius: 8px;"><i class="fa-solid fa-paper-plane me-2"></i> KIRIM TESTIMONI</button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Panel Kanan: Riwayat Testimoni -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm p-4 h-100">
            <h5 class="font-weight-bold mb-4 text-primary"><i class="fa-solid fa-history me-2"></i> Riwayat Ulasan Anda</h5>
            
            <?php if (!empty($my_testimonis)): ?>
                <div class="row g-3">
                    <?php foreach ($my_testimonis as $t): ?>
                        <div class="col-12">
                            <div class="p-3 border rounded-3 bg-light-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="text-warning">
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                            <i class="fa-<?= $i <= $t['rating'] ? 'solid' : 'regular'; ?> fa-star me-1" style="font-size: 12px;"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <div>
                                        <span class="badge rounded-pill bg-<?= $t['status'] == 'Aktif' ? 'success' : 'secondary'; ?> px-2 py-1" style="font-size: 10px; margin-right: 5px;">
                                            <?= $t['status'] == 'Aktif' ? 'Dipublikasikan' : 'Menunggu Moderasi'; ?>
                                        </span>
                                        <a href="testimoni.php?edit=<?= $t['id']; ?>" class="btn btn-sm btn-outline-warning py-0 px-2" style="font-size: 10px; border-radius: 50px;"><i class="fa-solid fa-pen-to-square me-1"></i> Edit</a>
                                    </div>
                                </div>
                                <p class="text-dark mb-1" style="font-size: 13px; font-style: italic; line-height: 1.6;">
                                    "<?= htmlspecialchars($t['komentar']); ?>"
                                </p>
                                <?php if (!empty($t['nama_kendaraan'])): ?>
                                    <span class="badge bg-light text-dark border mb-2 d-inline-block" style="font-size: 10px; font-weight: 500;">
                                        <i class="fa-solid fa-car me-1 text-primary"></i> Mobil: <?= htmlspecialchars($t['nama_kendaraan']); ?>
                                    </span>
                                <?php endif; ?>
                                <span class="text-muted d-block" style="font-size: 11px;">
                                    <i class="fa-regular fa-clock me-1"></i> Dikirim pada <?= date('d M Y, H:i', strtotime($t['created_at'])); ?> WIB
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <div class="fs-1 mb-3"><i class="fa-regular fa-comments"></i></div>
                    <p class="mb-0" style="font-size: 14px;">Anda belum pernah menulis testimoni.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

  <?php if ($edit_mode): ?>
  <script>
      document.addEventListener("DOMContentLoaded", function() {
          const formCard = document.getElementById("form-testimoni");
          if (formCard) {
              formCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
      });
  </script>
  <?php endif; ?>

<?php
require_once 'footer.php';
?>
