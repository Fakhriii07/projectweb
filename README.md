# bedly. — Platform Pemesanan & Perbandingan Harga Hotel

**bedly.** adalah aplikasi web pemesanan dan perbandingan harga hotel berbasis **PHP Native** dan **MySQL** yang dirancang dengan antarmuka modern, responsif, dan mendukung multi-bahasa (**Indonesia / Inggris**). Aplikasi ini mempermudah pengguna dalam mencari, membandingkan, memesan kamar hotel, hingga menerima E-Voucher resmi dengan QR Code, sekaligus menyediakan portal pengajuan mitra properti dan panel admin terpusat.

- **Live Website:** [https://bedly.my.id](https://bedly.my.id)

---

## Fitur-Fitur Utama

### Untuk Pengguna (Pelanggan)
- **Autentikasi Lengkap & Aman**: Registrasi dengan verifikasi **Email OTP 6 digit**, login dengan **Google OAuth 2.0**, fitur **Lupa Kata Sandi via Email OTP**, serta enkripsi password (`password_hash`) dan proteksi CSRF.
- **Pencarian, Filter & Rekomendasi Hotel**: Pencarian berdasarkan kota/tujuan, jumlah tamu & kamar, filter harga per malam, filter bintang hotel, pengurutan (*rekomendasi, harga terendah/tertinggi, rating tertinggi*), serta section **Rekomendasi Pilihan (Rating Tertinggi)**.
- **Detail Hotel & Ulasan Pelanggan**: Informasi fasilitas, perbandingan paket kamar (*Superior* / *Deluxe*), dan form ulasan & rating bintang dari tamu.
- **Daftar Favorit**: Menyimpan daftar hotel favorit (terhubung ke akun maupun sesi tamu).
- **Alur Checkout 3 Langkah & Kode Promo**: Pengisian data tamu, penerapan kode promo (contoh: `BEDLYBARU`), pemilihan metode pembayaran, dan ringkasan biaya transparan.
- **Pembayaran & E-Voucher Otomatis**: Integrasi **Payment Gateway**, pengiriman **E-Voucher otomatis ke email**, serta cetak/unduh **E-Voucher PDF lengkap dengan QR Code** (`pesanan.php` & `voucher_pdf.php`).
- **Live Chat Bantuan (`bantuan.php`)**: Fitur pesan langsung antara pelanggan dan Admin.
- **Portal Mitra Properti (`mitra.php`)**: Pengajuan pendaftaran hotel/properti oleh pemilik properti untuk ditinjau Admin.

### Untuk Admin (`admin/`)
- **Dashboard Ringkasan**: Statistik total hotel, pesanan, pengguna, dan pendapatan.
- **Kelola Hotel, Pesanan & Pengguna**: CRUD data hotel, pembaruan status pesanan, manajemen role akun (`user` / `admin`), lengkap dengan modal konfirmasi penghapusan.
- **Verifikasi Mitra Properti**: Meninjau, menyetujui, atau menolak pengajuan properti mitra.
- **Kotak Masuk Chat Bantuan**: Membalas pesan pelanggan secara langsung serta menghapus riwayat chat/pesan.

---

## Cara Menjalankan Website (Setup Lokal)

### 1. Prasyarat
- **WampServer** / **XAMPP** / **Laragon** dengan **PHP 8.0+** (ekstensi `mysqli` & `curl` aktif) dan **MySQL / MariaDB**.
- Web browser modern.

### 2. Clone Repository
```bash
git clone https://github.com/Fakhriii07/projectweb.git
```
Letakkan folder project di dalam direktori web server lokal (misalnya `C:\wamp64\www\bedly` atau `C:\xampp\htdocs\bedly`).

### 3. Import Database
1. Jalankan service **Apache** dan **MySQL** di WampServer/XAMPP.
2. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Buat database baru bernama **`db_bedly`**.
4. Import file SQL database (`db_bedly.sql`) ke dalam database **`db_bedly`**.

### 4. Konfigurasi Aplikasi
1. **Koneksi Database (`koneksi.php`)**:
   Sesuaikan host, username, password, dan nama database (default WAMP/XAMPP lokal):
   ```php
   $host = "localhost";
   $user = "root";
   $pass = "";
   $db   = "db_bedly";
   ```
2. **Konfigurasi Email SMTP (`mail_helper.php`)** *(opsional untuk kirim OTP & E-Voucher)*:
   Isi konstanta `BEDLY_SMTP_HOST`, `BEDLY_SMTP_PORT`, `BEDLY_SMTP_USER`, `BEDLY_SMTP_PASS`, dan `BEDLY_MAIL_FROM`.
3. **Konfigurasi Google OAuth (`google_config.php`)** *(opsional untuk login Google)*:
   Isi `BEDLY_GOOGLE_CLIENT_ID` dan `BEDLY_GOOGLE_CLIENT_SECRET` dari Google Cloud Console dengan Redirect URI `http://localhost/bedly/google_auth.php` (atau `https://domainanda.com/google_auth.php` di server produksi).

### 5. Jalankan Website
Buka browser dan akses:
```
http://localhost/bedly
```
Untuk masuk ke panel admin, akses:
```
http://localhost/bedly/admin
```

---

## Screenshot Tampilan Website


### 1. Halaman Utama (Beranda & Pencarian Hotel)
![Halaman Utama](screenshots/home.png)

### 2. Detail Hotel & Pilihan Kamar
![Detail Hotel](screenshots/detail.png)

### 3. Halaman Checkout & Pembayaran
![Checkout](screenshots/checkout.png)

### 4. Pesanan Saya & E-Voucher QR Code
![E-Voucher](screenshots/evoucher.png)

### 5. Panel Admin
![Admin Panel](screenshots/admin.png)
