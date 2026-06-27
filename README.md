# DriveRent - Sistem Informasi Manajemen & Rental Kendaraan

DriveRent adalah aplikasi sistem informasi manajemen dan rental kendaraan berbasis web yang modern, responsif, dan interaktif. Proyek ini dibangun menggunakan **PHP Native** untuk backend, **MySQL** sebagai database, serta **Bootstrap 5**, **jQuery**, **DataTables**, **Chart.js**, dan **SweetAlert2** untuk frontend yang interaktif dan premium.

Aplikasi ini ditujukan untuk memenuhi tugas **Proyek UAS (Ujian Akhir Semester) Pemrograman Web**.

---

## 🚀 Fitur Utama

### 👥 Sistem Multi-User & Role
Terdapat 3 level hak akses (Role) dengan dashboard dan fitur khusus:
1. **Admin**: Memiliki kendali penuh terhadap manajemen mobil, kategori, kelola akun staff & customer, approval pembayaran, registrasi pengembalian denda, rekapitulasi data dashboard (Chart.js), dan cetak laporan berkala.
2. **Staff**: Membantu operasional admin dalam memproses transaksi sewa, mencatat pengembalian mobil, dan memantau status pembayaran.
3. **Customer**: Dapat melihat katalog mobil, mencari cepat, mengisi formulir pemesanan online, mengunggah bukti pembayaran, serta memantau riwayat rental aktif maupun masa lalu.

### 🔐 Integrasi Google Sign-In (SSO)
Mendukung Login & Registrasi instan menggunakan akun Google secara native dan aman via **Google Identity Services API**.

### 📊 Dashboard Rekapitulasi Data
Menyediakan visualisasi data statistik berupa grafik pendapatan dan total armada teraktif menggunakan library **Chart.js** di dashboard admin.

### 📝 Alur Transaksi Rental & Keuangan Lengkap
* **Booking & Checkout**: Alur penyewaan terintegrasi dengan penghitungan durasi sewa secara dinamis.
* **Sistem Pembayaran**: Unggah bukti transfer/bayar dan review approval oleh admin.
* **Sistem Pengembalian & Denda**: Pengecekan status mobil kembali, kalkulasi hari terlambat secara otomatis, dan denda akumulatif harian.
* **Cetak Laporan**: Cetak invoice rental per transaksi dan cetak laporan rekapitulasi berkala terformat rapi ramah printer (Print-friendly CSS).

---

## 🛠️ Teknologi yang Digunakan

* **Backend**: PHP Native (v8.x recommended)
* **Database**: MySQL / MariaDB
* **Frontend Framework**: Bootstrap v5.3 (Premium Custom Blue Theme)
* **Library & Plugin**:
  - [Chart.js](https://www.chartjs.org/) (Grafik & Statistik)
  - [DataTables](https://datatables.net/) (Tabel dinamis dengan pencarian & filter cepat)
  - [SweetAlert2](https://sweetalert2.github.io/) (Pop-up interaktif & konfirmasi hapus data)
  - [FontAwesome v6](https://fontawesome.com/) (Ikon premium)
  - Google Fonts (Poppins & Inter)

---

## 📂 Struktur Direktori Proyek

```text
driverent/
├── admin/               # Panel Dashboard & CRUD untuk Admin & Staff
├── assets/              # Aset Statis (CSS, JS, Images, Font)
│   ├── css/             # Custom styling premium (style.css)
│   ├── js/              # Logika interaktif (main.js)
│   └── img/             # File gambar mobil berkualitas studio
├── config/              # Berisi file koneksi database & session helper (koneksi.php)
├── customer/            # Panel portal untuk penyewa / customer
├── database/            # Skema SQL database (rental.sql)
├── index.php            # Landing Page Utama publik
├── login.php            # Halaman login multi-user & Google Sign-In
├── register.php         # Halaman registrasi customer
├── auth-google.php      # Handler verifikasi token login Google
└── README.md            # Dokumentasi proyek
```

---

## 💻 Panduan Instalasi Lokal

### 1. Prasyarat Sistem
Pastikan komputer Anda sudah terpasang:
* **XAMPP** (dengan PHP versi 8.0 ke atas dan MySQL aktif).
* Web Browser modern.

### 2. Kloning / Download Proyek
Pindahkan seluruh isi folder `driverent` ke folder server lokal Anda:
* Pengguna XAMPP Windows: `C:\xampp\htdocs\driverent\`

### 3. Konfigurasi Database
1. Buka browser dan akses **`http://localhost/phpmyadmin`**.
2. Buat database baru bernama **`driverent_db`**.
3. Klik tab **Import** pada database baru tersebut.
4. Pilih file SQL yang berada di folder proyek: `database/rental.sql` lalu klik **Import / Go**.
5. Cek file konfigurasi koneksi di `config/koneksi.php` untuk memastikan kecocokan username & password database Anda (default user XAMPP adalah `root` tanpa password).

### 4. Menjalankan Aplikasi
* Jika ditaruh di `htdocs`, akses melalui: `http://localhost/driverent/`
* Jika menggunakan built-in PHP development server, jalankan di command prompt folder proyek:
  ```bash
  php -S localhost:8000
  ```
  Lalu buka: **`http://localhost:8000`**

---

## 🔑 Akun Demo Pengujian

Anda dapat mencoba sistem menggunakan akun demo bawaan berikut:

| Peran (Role) | Email | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@driverent.com` | `admin123` | Manajemen Penuh, Grafik, Laporan, Approval |
| **Staff** | `staff@driverent.com` | `staff123` | Kelola transaksi, pengembalian, & review |
| **Customer** | `customer@driverent.com` | `customer123` | Booking mobil, upload bukti transfer, riwayat |

---

## ⚙️ Cara Mengaktifkan Google Login Asli
Untuk mengaktifkan login Google agar berfungsi dengan akun Google Anda sendiri:
1. Buka [Google Cloud Console](https://console.cloud.google.com/).
2. Buat kredensial **OAuth Client ID** baru tipe **Web Application**.
3. Masukkan Authorized JavaScript Origins: `http://localhost:8000` (atau port Anda).
4. Masukkan Authorized Redirect URIs: `http://localhost:8000/auth-google.php`.
5. Salin Client ID Anda, buka file `config/koneksi.php` lalu ganti nilai konstanta `GOOGLE_CLIENT_ID` dengan ID asli Anda.

---
*Proyek ini dirancang secara orisinil tanpa menggunakan template siap pakai untuk menjaga keaslian kode dan estetika premium.*
