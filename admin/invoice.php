<?php
// admin/invoice.php
// Invoice / Nota Transaksi Rental - Admin, Staff, & Customer View

require_once '../config/koneksi.php';

// Cek apakah invoice terkirim di URL
$invoice = isset($_GET['invoice']) ? escape($_GET['invoice']) : '';

if (empty($invoice)) {
    die("<div style='text-align:center; padding: 50px;'><h3>Invoice tidak valid!</h3></div>");
}

// Fetch detail transaksi rental
$sql = "SELECT r.*, c.nama as nama_customer, c.email as email_customer, c.hp as hp_customer, c.alamat as alamat_customer, 
               k.nama_kendaraan, k.merk, k.plat_nomor, k.transmisi, 
               p.total_bayar, p.metode_pembayaran, p.status_pembayaran, 
               ret.tanggal_kembali_real, ret.telat, ret.denda as denda_perhari, ret.total_denda, ret.status_kembali,
               pr.nama_promo, pr.diskon
        FROM rental r 
        JOIN customers c ON r.customer_id = c.id 
        JOIN kendaraan k ON r.kendaraan_id = k.id 
        JOIN pembayaran p ON r.id = p.rental_id 
        JOIN pengembalian ret ON r.id = ret.rental_id 
        LEFT JOIN promo pr ON r.promo_id = pr.id
        WHERE r.invoice = '$invoice'";

$result = mysqli_query($koneksi, $sql);

if (mysqli_num_rows($result) === 0) {
    die("<div style='text-align:center; padding: 50px;'><h3>Transaksi dengan nomor invoice $invoice tidak ditemukan!</h3></div>");
}

$data = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= $data['invoice']; ?> - DriveRent</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Inter', sans-serif;
            color: #1e293b;
        }
        .invoice-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            max-width: 800px;
            margin: 40px auto;
            padding: 40px;
            border: 1px solid #e2e8f0;
        }
        .invoice-logo {
            font-size: 28px;
            font-weight: 700;
            color: #2563eb;
            font-family: 'Poppins', sans-serif;
        }
        .table-invoice th {
            background-color: #f8fafc;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }
        .badge-status {
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-lunas { background-color: rgba(16, 185, 129, 0.1); color: #10b981; }
        .badge-belum { background-color: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .badge-dp { background-color: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .badge-dikembalikan { background-color: rgba(6, 182, 212, 0.1); color: #06b6d4; }

        @media print {
            body {
                background-color: white !important;
            }
            .invoice-card {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <!-- Floating Actions Panel -->
        <div class="max-width-800 mx-auto text-end mt-4 mb-2 no-print" style="max-width: 800px;">
            <button onclick="window.print()" class="btn btn-primary px-4 py-2"><i class="fa-solid fa-print me-2"></i> Cetak Invoice</button>
            <button onclick="window.close()" class="btn btn-outline-secondary px-4 py-2 ms-2">Tutup</button>
        </div>

        <!-- Invoice Layout -->
        <div class="invoice-card">
            <!-- Header -->
            <div class="row align-items-center mb-5">
                <div class="col-sm-6 text-center text-sm-start mb-3 mb-sm-0">
                    <span class="invoice-logo"><i class="fa-solid fa-car-side me-2"></i> DriveRent</span>
                    <p class="text-muted mb-0 mt-1" style="font-size: 13px;">Sistem Rental Kendaraan Profesional Terpercaya</p>
                </div>
                <div class="col-sm-6 text-center text-sm-end">
                    <h4 class="font-weight-bold mb-1">INVOICE</h4>
                    <span class="text-primary font-weight-bold font-monospace"><?= $data['invoice']; ?></span>
                </div>
            </div>

            <!-- Customer & Rental Meta -->
            <div class="row g-4 mb-5 pb-4 border-bottom">
                <div class="col-md-6">
                    <span class="text-muted d-block uppercase mb-2" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">DISEWA OLEH:</span>
                    <h6 class="font-weight-bold mb-1"><?= htmlspecialchars($data['nama_customer']); ?></h6>
                    <p class="text-muted mb-1" style="font-size: 13px;"><i class="fa-solid fa-phone me-2"></i><?= $data['hp_customer']; ?></p>
                    <p class="text-muted mb-1" style="font-size: 13px;"><i class="fa-solid fa-envelope me-2"></i><?= $data['email_customer']; ?></p>
                    <p class="text-muted mb-0" style="font-size: 13px;"><i class="fa-solid fa-location-dot me-2"></i><?= htmlspecialchars($data['alamat_customer']); ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <span class="text-muted d-block uppercase mb-2" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">DETAIL TRANSAKSI:</span>
                    <p class="mb-1" style="font-size: 14px;">Tgl Rental: <strong><?= date('d M Y', strtotime($data['tanggal_rental'])); ?></strong></p>
                    <p class="mb-1" style="font-size: 14px;">Tgl Pengembalian: <strong><?= date('d M Y', strtotime($data['tanggal_kembali'])); ?></strong></p>
                    <p class="mb-1" style="font-size: 14px;">Durasi: <strong><?= $data['durasi']; ?> Hari</strong></p>
                    <p class="mb-0" style="font-size: 14px;">Status Pembayaran: 
                        <?php if($data['status_pembayaran'] == 'Lunas'): ?>
                            <span class="badge-status badge-lunas">Lunas</span>
                        <?php elseif($data['status_pembayaran'] == 'DP'): ?>
                            <span class="badge-status badge-dp">DP</span>
                        <?php elseif($data['status_pembayaran'] == 'Dikembalikan'): ?>
                            <span class="badge-status badge-dikembalikan">Dikembalikan</span>
                        <?php else: ?>
                            <span class="badge-status badge-belum">Belum Bayar</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <!-- Invoice Item Table -->
            <table class="table table-invoice mb-5">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Deskripsi Item</th>
                        <th>Plat Nomor</th>
                        <th class="text-end">Harga / Hari</th>
                        <th class="text-end">Durasi</th>
                        <th class="text-end" style="width: 150px;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>1</td>
                        <td>
                            <strong>Sewa Mobil: <?= htmlspecialchars($data['nama_kendaraan']); ?></strong>
                            <div class="text-muted" style="font-size: 11px;">Merk: <?= $data['merk']; ?> - Transmisi: <?= $data['transmisi']; ?></div>
                        </td>
                        <td><span class="font-monospace text-uppercase"><?= $data['plat_nomor']; ?></span></td>
                        <td class="text-end"><?= rupiah($data['harga_perhari']); ?></td>
                        <td class="text-end"><?= $data['durasi']; ?> Hari</td>
                        <td class="text-end"><strong class="text-dark"><?= rupiah($data['durasi'] * $data['harga_perhari']); ?></strong></td>
                    </tr>

                    <!-- Promo Diskon jika ada -->
                    <?php if (!empty($data['nama_promo'])): 
                        $subtotal = $data['durasi'] * $data['harga_perhari'];
                        $potongan = $subtotal - $data['total_harga'];
                    ?>
                        <tr class="text-success">
                            <td>-</td>
                            <td>
                                <strong>Promo: <?= htmlspecialchars($data['nama_promo']); ?> (<?= $data['diskon']; ?>% OFF)</strong>
                            </td>
                            <td>-</td>
                            <td class="text-end">-</td>
                            <td class="text-end">-</td>
                            <td class="text-end"><strong>-<?= rupiah($potongan); ?></strong></td>
                        </tr>
                    <?php endif; ?>
                    
                    <!-- Denda Item jika ada -->
                    <?php if ($data['total_denda'] > 0): ?>
                        <tr>
                            <td>2</td>
                            <td>
                                <strong>Denda Keterlambatan Pengembalian</strong>
                                <div class="text-muted" style="font-size: 11px;">Terlambat: <?= $data['telat']; ?> Hari (Tarif denda per hari: <?= rupiah($data['denda_perhari']); ?>)</div>
                            </td>
                            <td>-</td>
                            <td class="text-end"><?= rupiah($data['denda_perhari']); ?></td>
                            <td class="text-end"><?= $data['telat']; ?> Hari</td>
                            <td class="text-end"><strong class="text-danger"><?= rupiah($data['total_denda']); ?></strong></td>
                        </tr>
                    <?php endif; ?>

                    <!-- Kalkulasi Akhir -->
                    <tr class="border-top">
                        <td colspan="4" class="border-0"></td>
                        <td class="text-end fw-bold py-3">GRAND TOTAL:</td>
                        <td class="text-end fw-bold py-3 text-primary fs-5"><?= rupiah($data['total_bayar']); ?></td>
                    </tr>
                </tbody>
            </table>

            <!-- Footer & QR Code -->
            <div class="row align-items-end pt-4 border-top">
                <div class="col-sm-8 mb-3 mb-sm-0">
                    <h6 class="font-weight-bold mb-2">Syarat & Ketentuan Rental:</h6>
                    <ol class="text-muted ps-3 mb-0" style="font-size: 11px; line-height: 1.6;">
                        <li>Penyewa wajib menunjukkan SIM A dan KTP asli saat serah terima kendaraan.</li>
                        <li>Keterlambatan pengembalian dikenakan denda sesuai tarif denda per hari yang tertera.</li>
                        <li>Kerusakan unit kendaraan selama masa rental sepenuhnya menjadi tanggung jawab penyewa sesuai ketentuan polis.</li>
                    </ol>
                </div>
                <div class="col-sm-4 text-center text-sm-end">
                    <!-- QR Code Integrasi -->
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?= $data['invoice']; ?>" class="img-thumbnail" alt="Invoice QR" style="width: 100px; height: 100px;">
                    <small class="text-muted d-block mt-2 font-monospace" style="font-size: 10px;">Scan to Verify</small>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
