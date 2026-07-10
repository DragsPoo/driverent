<?php
// admin/log.php
// Halaman untuk menampilkan Log Aktivitas Pengguna (Hanya Admin)

require_once '../config/koneksi.php';

// Proteksi Tambahan: Hanya Admin (role_id 1) yang boleh melihat log
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    $_SESSION['error'] = 'Anda tidak memiliki hak akses untuk melihat log aktivitas!';
    header("Location: dashboard.php");
    exit;
}

// Ambil log aktivitas beserta data user terkait
$query_logs = "SELECT al.*, u.nama, u.email FROM activity_log al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC";
$result_logs = mysqli_query($koneksi, $query_logs);

// Sekarang kita sertakan header.php untuk merender HTML & Navigasi
require_once 'header.php';
?>

<div class="container-fluid py-4">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-dark font-weight-bold"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> Log Aktivitas Sistem</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-4" style="font-size: 14px;">
                Daftar log aktivitas mendeteksi semua interaksi penting dalam sistem, termasuk pendaftaran, login, transaksi rental, pembayaran, dan pencatatan denda.
            </p>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle border-light" id="logsTable">
                    <thead class="table-light text-secondary" style="font-size: 13px;">
                        <tr>
                            <th width="5%">No</th>
                            <th width="18%">Waktu (WIB)</th>
                            <th width="20%">Pengguna</th>
                            <th width="20%">Aktivitas</th>
                            <th width="37%">Keterangan Detail</th>
                        </tr>
                    </thead>
                    <tbody style="font-size: 13px;">
                        <?php 
                        $no = 1; 
                        while ($log = mysqli_fetch_assoc($result_logs)): 
                            // Format Waktu
                            $waktu = date('d F Y, H:i:s', strtotime($log['created_at']));
                            
                            // Badge warna berdasarkan jenis aktivitas
                            $badge_class = 'bg-secondary';
                            $activity = strtolower($log['aktivitas']);
                            if (strpos($activity, 'login') !== false) {
                                $badge_class = 'bg-success';
                            } else if (strpos($activity, 'register') !== false || strpos($activity, 'tambah') !== false) {
                                $badge_class = 'bg-info';
                            } else if (strpos($activity, 'bayar') !== false || strpos($activity, 'lunas') !== false) {
                                $badge_class = 'bg-warning text-dark';
                            } else if (strpos($activity, 'denda') !== false || strpos($activity, 'terlambat') !== false || strpos($activity, 'hapus') !== false) {
                                $badge_class = 'bg-danger';
                            } else if (strpos($activity, 'kembali') !== false || strpos($activity, 'selesai') !== false) {
                                $badge_class = 'bg-primary';
                            }
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= $waktu; ?></td>
                                <td>
                                    <?php if ($log['user_id']): ?>
                                        <div class="font-weight-bold text-dark"><?= htmlspecialchars($log['nama']); ?></div>
                                        <div class="text-muted" style="font-size: 11px;"><?= htmlspecialchars($log['email']); ?></div>
                                    <?php else: ?>
                                        <span class="text-muted italic">Sistem Otomatis / Guest</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-2 <?= $badge_class; ?>" style="font-size: 11px;">
                                        <?= strtoupper(htmlspecialchars($log['aktivitas'])); ?>
                                    </span>
                                </td>
                                <td class="text-muted"><?= htmlspecialchars($log['detail']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>

<!-- Script khusus inisialisasi DataTables untuk tabel log -->
<script>
$(document).ready(function() {
    $('#logsTable').DataTable({
        "order": [[1, "desc"]], // Default urutan waktu terbaru
        "language": {
            "search": "Cari Log:",
            "lengthMenu": "Tampilkan _MENU_ entri log",
            "zeroRecords": "Tidak ditemukan log yang cocok",
            "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ log",
            "infoEmpty": "Menampilkan 0 sampai 0 dari 0 log",
            "paginate": {
                "next": "Berikutnya",
                "previous": "Sebelumnya"
            }
        }
    });
});
</script>
