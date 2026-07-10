<?php
// customer/profil.php
// Edit Profil Customer & Ganti Password - Customer Dashboard Access

require_once '../config/koneksi.php';

// Proteksi halaman: Cek login & role (Customer = 3)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 3) {
    $_SESSION['error'] = 'Anda harus login terlebih dahulu!';
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$customer_id = $_SESSION['customer_id'];
$error = '';
$success = '';

// Ambil info detail customer & akun user saat ini
$user = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT u.*, c.hp, c.alamat FROM users u 
                                                   JOIN customers c ON u.id = c.user_id 
                                                   WHERE u.id = $user_id"));

// 0. UPDATE FOTO PROFIL (AJAX Cropper.js)
if (isset($_POST['upload_avatar'])) {
    // Hapus output yang tidak diinginkan sebelum mengirim JSON
    if (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/json');
    
    if (!isset($_POST['image']) || empty($_POST['image'])) {
        echo json_encode(['success' => false, 'message' => 'Data gambar kosong atau tidak valid.']);
        exit;
    }
    
    $image_data = $_POST['image'];
    
    // Parse base64
    if (strpos($image_data, ';') !== false && strpos($image_data, ',') !== false) {
        list($type, $image_data) = explode(';', $image_data);
        list(, $image_data) = explode(',', $image_data);
    }
    $image_data = base64_decode($image_data);
    
    if (!$image_data) {
        echo json_encode(['success' => false, 'message' => 'Gagal mendekode data base64 gambar.']);
        exit;
    }
    
    // Buat folder jika belum ada
    $folder_path = '../assets/img/avatar/';
    if (!file_exists($folder_path)) {
        mkdir($folder_path, 0777, true);
    }
    
    // Hapus foto lama jika ada
    if (!empty($user['foto']) && file_exists($folder_path . $user['foto'])) {
        @unlink($folder_path . $user['foto']);
    }
    
    // Simpan foto baru
    $file_name = 'avatar_' . $user_id . '_' . time() . '.png';
    $save_file = file_put_contents($folder_path . $file_name, $image_data);
    
    if ($save_file) {
        $update = mysqli_query($koneksi, "UPDATE users SET foto = '$file_name' WHERE id = $user_id");
        if ($update) {
            $_SESSION['foto'] = $file_name;
            log_activity($user_id, 'Update Avatar', 'Memperbarui foto profil menggunakan Cropper.js.');
            echo json_encode(['success' => true, 'message' => 'Foto profil berhasil diperbarui!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui database: ' . mysqli_error($koneksi)]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan berkas gambar di server. Periksa izin tulis folder.']);
    }
    exit;
}

// 1. UPDATE DETAIL PROFIL CUSTOMER
if (isset($_POST['update_profile'])) {
    $nama = escape($_POST['nama']);
    $email = escape($_POST['email']);
    $hp = escape($_POST['hp']);
    $alamat = escape($_POST['alamat']);

    if (empty($nama) || empty($email) || empty($hp) || empty($alamat)) {
        $error = 'Semua field wajib diisi!';
    } else {
        // Cek email duplikat
        $check_email = mysqli_query($koneksi, "SELECT id FROM users WHERE email = '$email' AND id != $user_id");
        if (mysqli_num_rows($check_email) > 0) {
            $error = 'Email sudah digunakan oleh akun lain!';
        } else {
            mysqli_begin_transaction($koneksi);
            try {
                // A. Update users
                mysqli_query($koneksi, "UPDATE users SET nama = '$nama', email = '$email' WHERE id = $user_id");

                // B. Update customers
                mysqli_query($koneksi, "UPDATE customers SET nama = '$nama', email = '$email', hp = '$hp', alamat = '$alamat' WHERE user_id = $user_id");

                mysqli_commit($koneksi);
                
                // Update Session
                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;

                log_activity($user_id, 'Update Profile', 'Memperbarui profil pribadi.');
                $_SESSION['swal_success'] = 'Profil berhasil diperbarui!';
                header("Location: profil.php");
                exit;
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $error = 'Gagal menyimpan perubahan profil.';
            }
        }
    }
}

// 2. UPDATE PASSWORD CUSTOMER
if (isset($_POST['update_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Semua field password wajib diisi!';
    } else if ($new_password !== $confirm_password) {
        $error = 'Konfirmasi password baru tidak cocok!';
    } else if (strlen($new_password) < 6) {
        $error = 'Password baru minimal harus 6 karakter!';
    } else {
        // Cek password lama
        if (password_verify($old_password, $user['password'])) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET password = '$hashed' WHERE id = $user_id";
            if (mysqli_query($koneksi, $sql)) {
                log_activity($user_id, 'Change Password', 'Mengubah password akun.');
                $_SESSION['swal_success'] = 'Password berhasil diubah!';
                header("Location: profil.php");
                exit;
            } else {
                $error = 'Gagal mengubah password.';
            }
        } else {
            $error = 'Password lama Anda salah!';
        }
    }
}

// Sekarang kita sertakan header.php untuk merender HTML & Navigasi
require_once 'header.php';
?>

<!-- Load Cropper.js CDN -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>

<div class="row g-4">
    <!-- Panel Kiri: Edit Foto & Detail Profil -->
    <div class="col-md-6">
        <!-- Card 1: Foto Profil (Avatar) -->
        <div class="card border-0 shadow-sm p-4 mb-4 text-center" style="border-radius: var(--radius-lg);">
            <h5 class="font-weight-bold mb-4 text-primary text-start"><i class="fa-solid fa-camera me-2"></i> Foto Profil</h5>
            <div class="position-relative d-inline-block mx-auto mb-3" style="width: 140px; height: 140px;">
                <?php if (!empty($user['foto']) && file_exists('../assets/img/avatar/' . $user['foto'])): ?>
                    <img id="avatar-preview" src="../assets/img/avatar/<?= $user['foto']; ?>" class="rounded-circle shadow-sm" style="width: 140px; height: 140px; object-fit: cover; border: 4px solid var(--primary-light);">
                <?php else: ?>
                    <div id="avatar-placeholder" class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm font-weight-bold" style="width: 140px; height: 140px; font-size: 48px; border: 4px solid #e2e8f0;">
                        <?= strtoupper(substr($user['nama'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <label for="avatar-input" class="btn btn-outline-primary btn-sm px-3 rounded-pill" style="cursor: pointer; font-weight: 600;">
                    <i class="fa-solid fa-upload me-1"></i> Pilih & Potong Foto
                </label>
                <input type="file" id="avatar-input" accept="image/*" class="d-none">
                <small class="text-muted d-block mt-2" style="font-size: 11px;">Mendukung PNG, JPG, JPEG. Maksimal 3MB.</small>
            </div>
        </div>

        <!-- Card 2: Detail Profil Form -->
        <div class="card border-0 shadow-sm p-4" style="border-radius: var(--radius-lg);">
            <h5 class="font-weight-bold mb-4 text-primary"><i class="fa-solid fa-user-pen me-2"></i> Perbarui Detail Profil</h5>
            
            <?php if (!empty($error) && isset($_POST['update_profile'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: var(--radius-md); font-size: 13px;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label for="nama" class="form-label" style="font-size: 13px; font-weight: 500;">Nama Lengkap</label>
                    <input type="text" name="nama" id="nama" class="form-control" value="<?= htmlspecialchars($user['nama']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label" style="font-size: 13px; font-weight: 500;">Alamat Email</label>
                    <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="hp" class="form-label" style="font-size: 13px; font-weight: 500;">Nomor HP</label>
                    <input type="text" name="hp" id="hp" class="form-control" value="<?= htmlspecialchars($user['hp']); ?>" required>
                </div>
                <div class="mb-4">
                    <label for="alamat" class="form-label" style="font-size: 13px; font-weight: 500;">Alamat Rumah</label>
                    <textarea name="alamat" id="alamat" class="form-control" rows="3" required><?= htmlspecialchars($user['alamat']); ?></textarea>
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary px-4 font-weight-bold" style="border-radius: var(--radius-md);"><i class="fa-solid fa-floppy-disk me-2"></i> SIMPAN PROFIL</button>
            </form>
        </div>
    </div>

    <!-- Panel Kanan: Ganti Password -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-4" style="border-radius: var(--radius-lg);">
            <h5 class="font-weight-bold mb-4 text-danger"><i class="fa-solid fa-key me-2"></i> Ganti Password Akun</h5>

            <?php if (!empty($error) && isset($_POST['update_password'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: var(--radius-md); font-size: 13px;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label for="old_password" class="form-label" style="font-size: 13px; font-weight: 500;">Password Saat Ini</label>
                    <input type="password" name="old_password" id="old_password" class="form-control" placeholder="Masukkan password sekarang" required>
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label" style="font-size: 13px; font-weight: 500;">Password Baru</label>
                    <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Minimal 6 karakter" required>
                </div>
                <div class="mb-4">
                    <label for="confirm_password" class="form-label" style="font-size: 13px; font-weight: 500;">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Ulangi password baru" required>
                </div>
                <button type="submit" name="update_password" class="btn btn-danger px-4 font-weight-bold" style="border-radius: var(--radius-md);"><i class="fa-solid fa-key me-2"></i> PERBARUI PASSWORD</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal Cropper.js -->
<div class="modal fade" id="cropperModal" tabindex="-1" aria-labelledby="cropperModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: var(--radius-lg);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title font-weight-bold" id="cropperModalLabel">Sesuaikan & Potong Foto Profil</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p class="text-muted mb-3" style="font-size: 13px;">Geser, perbesar/perkecil, atau putar gambar untuk memposisikan area lingkaran dengan pas.</p>
                <div class="image-container mx-auto" style="max-height: 400px; max-width: 100%; overflow: hidden; background: #f8fafc; border-radius: var(--radius-md);">
                    <img id="cropper-image" src="" style="max-width: 100%; display: block;">
                </div>
                <div class="d-flex justify-content-center gap-2 mt-3 flex-wrap">
                    <button type="button" class="btn btn-light btn-sm" id="btn-zoom-in"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Zoom In</button>
                    <button type="button" class="btn btn-light btn-sm" id="btn-zoom-out"><i class="fa-solid fa-magnifying-glass-minus me-1"></i> Zoom Out</button>
                    <button type="button" class="btn btn-light btn-sm" id="btn-rotate-left"><i class="fa-solid fa-rotate-left me-1"></i> Putar Kiri</button>
                    <button type="button" class="btn btn-light btn-sm" id="btn-rotate-right"><i class="fa-solid fa-rotate-right me-1"></i> Putar Kanan</button>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary font-weight-bold px-4" id="btn-crop-save"><i class="fa-solid fa-circle-check me-2"></i> SIMPAN FOTO</button>
            </div>
        </div>
    </div>
</div>
<?php
require_once 'footer.php';
?>

<script>
$(document).ready(function() {
    let cropper;
    const avatarInput = document.getElementById('avatar-input');
    const cropperImage = document.getElementById('cropper-image');
    const cropperModal = new bootstrap.Modal(document.getElementById('cropperModal'));

    avatarInput.addEventListener('change', function(e) {
        const files = e.target.files;
        if (files && files.length > 0) {
            const file = files[0];
            if (file.size > 3 * 1024 * 1024) {
                Swal.fire('Error', 'Ukuran berkas maksimal adalah 3MB!', 'error');
                avatarInput.value = '';
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(event) {
                cropperImage.src = event.target.result;
                cropperModal.show();
            };
            reader.readAsDataURL(file);
        }
    });

    $('#cropperModal').on('shown.bs.modal', function() {
        cropper = new Cropper(cropperImage, {
            aspectRatio: 1,
            viewMode: 1,
            dragMode: 'move',
            autoCropArea: 0.8,
            restore: false,
            guides: false,
            center: true,
            highlight: false,
            cropBoxMovable: false,
            cropBoxResizable: false,
            toggleDragModeOnDblclick: false,
            ready: function() {
                // Style target circle mask
                $('.cropper-view-box').css({
                    'border-radius': '50%',
                    'outline': '0'
                });
                $('.cropper-face').css({
                    'border-radius': '50%'
                });
            }
        });
    }).on('hidden.bs.modal', function() {
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
        avatarInput.value = '';
    });

    // Control buttons
    $('#btn-zoom-in').on('click', function() { if (cropper) cropper.zoom(0.1); });
    $('#btn-zoom-out').on('click', function() { if (cropper) cropper.zoom(-0.1); });
    $('#btn-rotate-left').on('click', function() { if (cropper) cropper.rotate(-90); });
    $('#btn-rotate-right').on('click', function() { if (cropper) cropper.rotate(90); });

    // Save cropped image
    $('#btn-crop-save').on('click', function() {
        if (!cropper) return;
        
        const btn = $(this);
        const originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-2"></i> Menyimpan...');

        // Get canvas
        const canvas = cropper.getCroppedCanvas({
            width: 300,
            height: 300
        });

        const base64Image = canvas.toDataURL('image/png');

        // Post via AJAX
        $.ajax({
            url: 'profil.php',
            type: 'POST',
            data: {
                upload_avatar: true,
                image: base64Image
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: response.message,
                        icon: 'success',
                        confirmButtonColor: '#2563EB'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Gagal', response.message, 'error');
                    btn.prop('disabled', false).html(originalText);
                }
            },
            error: function(xhr, status, error) {
                console.error(xhr.responseText);
                Swal.fire('Error', 'Terjadi kesalahan sistem: ' + xhr.responseText, 'error');
                btn.prop('disabled', false).html(originalText);
            }
        });
    });
});
</script>

