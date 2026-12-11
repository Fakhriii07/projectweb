<?php
require_once 'koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'id';

ensure_bedly_features_schema($koneksi);

$error   = '';
$success = isset($_GET['submitted'])
    ? ($lang === 'en'
        ? 'Your partner application has been submitted! Our Market Manager (Admin) will verify your property and documents.'
        : 'Pengajuan properti mitra berhasil dikirim! Tim Market Manager (Admin) kami akan memverifikasi data dan dokumen Anda.')
    : '';

// Proses pengajuan mitra properti (wajib login)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_mitra'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php?redirect=mitra.php');
        exit;
    }
    if (!bedly_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = $lang === 'en' ? 'Invalid session token.' : 'Sesi tidak valid. Silakan muat ulang halaman.';
    } else {
        $uid           = (int)$_SESSION['user_id'];
        $nama_properti = trim($_POST['nama_properti'] ?? '');
        $tipe_properti = trim($_POST['tipe_properti'] ?? 'Hotel');
        $kota          = trim($_POST['kota'] ?? '');
        $alamat        = trim($_POST['alamat'] ?? '');
        $bintang       = max(1, min(5, (int)($_POST['bintang'] ?? 4)));
        $harga         = max(100000, (int)($_POST['harga_per_malam'] ?? 500000));
        $fasilitas     = trim($_POST['fasilitas'] ?? 'WiFi Gratis, AC, Parkir');
        $deskripsi     = trim($_POST['deskripsi'] ?? '');
        $gambar        = trim($_POST['gambar'] ?? '');
        $nama_pemilik  = trim($_POST['nama_pemilik'] ?? '');
        $email_bisnis  = trim($_POST['email_bisnis'] ?? '');
        $no_hp         = trim($_POST['no_hp'] ?? '');
        $no_ktp        = trim($_POST['no_ktp'] ?? '');
        $nama_bank     = trim($_POST['nama_bank'] ?? '');
        $no_rekening   = trim($_POST['no_rekening'] ?? '');
        $izin_usaha    = trim($_POST['izin_usaha'] ?? '');

        if ($gambar === '') {
            $gambar = 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1000&q=80';
        }

        if ($nama_properti === '' || $kota === '' || $alamat === '' || $nama_pemilik === '' || !filter_var($email_bisnis, FILTER_VALIDATE_EMAIL) || $no_hp === '' || $no_ktp === '' || $nama_bank === '' || $no_rekening === '') {
            $error = $lang === 'en'
                ? 'Please complete all required property details and partner documents.'
                : 'Harap lengkapi seluruh detail properti dan dokumen mitra yang wajib diisi.';
        } else {
            $ins = mysqli_prepare(
                $koneksi,
                "INSERT INTO partner_applications
                 (user_id, nama_properti, tipe_properti, kota, alamat, bintang, harga_per_malam, fasilitas, deskripsi, gambar,
                  nama_pemilik, email_bisnis, no_hp, no_ktp, nama_bank, no_rekening, izin_usaha, komisi_persen, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 15, 'Menunggu Verifikasi')"
            );
            mysqli_stmt_bind_param(
                $ins,
                'issssiissssssssss',
                $uid,
                $nama_properti,
                $tipe_properti,
                $kota,
                $alamat,
                $bintang,
                $harga,
                $fasilitas,
                $deskripsi,
                $gambar,
                $nama_pemilik,
                $email_bisnis,
                $no_hp,
                $no_ktp,
                $nama_bank,
                $no_rekening,
                $izin_usaha
            );
            if (mysqli_stmt_execute($ins)) {
                header('Location: mitra.php?submitted=1#riwayat-mitra');
                exit;
            } else {
                $error = 'Gagal menyimpan pengajuan mitra.';
            }
        }
    }
}

$my_apps = [];
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $st  = mysqli_prepare($koneksi, "SELECT * FROM partner_applications WHERE user_id = ? ORDER BY created_at DESC");
    mysqli_stmt_bind_param($st, 'i', $uid);
    mysqli_stmt_execute($st);
    $my_apps = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
}

$csrf_token = bedly_csrf_token();
$page_title = ($lang === 'en' ? 'Partner Portal (Mitra)' : 'Portal Mitra Akomodasi') . ' – bedly.';
include 'navbar.php';
?>

<!-- HERO SPLIT ALA TRAVELOKA PARTNER (Putih Bersih + Foto Pemandangan di Kanan) -->
<style>
@keyframes partnerFadeUp {
    from { opacity: 0; transform: translateY(14px); }
    to   { opacity: 1; transform: translateY(0); }
}
.partner-hero-animate {
    animation: partnerFadeUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.partner-dynamic-word {
    display: inline-block;
    color: var(--bedly-coral);
    transition: opacity 0.32s ease, transform 0.32s ease;
}
.partner-dynamic-word.is-changing {
    opacity: 0;
    transform: translateY(6px);
}
</style>
<section class="bg-white position-relative overflow-hidden border-bottom" style="padding-bottom: 54px;">
    <div class="container">
        <div class="row align-items-center g-0" style="min-height: 390px;">
            <div class="col-12 col-lg-5 py-5 pe-lg-4 position-relative partner-hero-animate" style="z-index: 2;">
                <h1 class="display-6 fw-bold mb-3" style="color: #0F172A; letter-spacing: -0.02em; line-height: 1.25;">
                    <?= $lang === 'en' ? 'The Smart Way to Welcome' : 'Cara Cerdas Menjangkau' ?>
                    <span id="partnerDynamicText" class="partner-dynamic-word">
                        <?= $lang === 'en' ? 'More Guests' : 'Lebih Banyak Tamu' ?>
                    </span>
                </h1>
                <p class="text-muted mb-4" style="font-size: 1rem; line-height: 1.6;">
                    <?= $lang === 'en'
                        ? 'Open your doors to thousands of travelers looking to stay with you. List your Hotel, Villa, Apartment, or Homestay in minutes.'
                        : 'Buka pintu properti Anda untuk ribuan wisatawan. Daftarkan Hotel, Vila, Apartemen, atau Homestay Anda dengan alur verifikasi yang mudah dan transparan.' ?>
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="#form-mitra" class="btn btn-coral rounded-3 px-4 py-2 fw-semibold">
                        <?= $lang === 'en' ? 'List Your Property' : 'Daftarkan Properti' ?>
                    </a>
                    <a href="#tentang-mitra" class="btn btn-outline-secondary rounded-3 px-4 py-2 fw-semibold">
                        <?= $lang === 'en' ? 'Learn How It Works' : 'Pelajari Alurnya' ?>
                    </a>
                </div>
            </div>

            <div class="col-12 col-lg-7 position-relative" style="min-height: 360px;">
                <div class="w-100 h-100 rounded-4 overflow-hidden position-relative" style="min-height: 360px;">
                    <img src="https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1400&q=80"
                         alt="Pemandangan Destinasi Wisata bedly."
                         class="w-100 h-100 object-fit-cover" style="min-height: 360px; max-height: 410px;">
                    <div class="d-none d-lg-block position-absolute top-0 bottom-0 start-0"
                         style="width: 140px; background: linear-gradient(90deg, #ffffff 0%, rgba(255,255,255,0) 100%);"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- BAR MITRA MELAYANG (Sama seperti di Dashboard) -->
<?php
$mitra_logos = [
    ['nama' => 'Booking.com', 'logo' => 'https://upload.wikimedia.org/wikipedia/commons/e/e3/Booking.com_logo2.png?utm_source=commons.wikimedia.org&utm_campaign=index&utm_content=original'],
    ['nama' => 'Trivago',     'logo' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b9/Trivago_logo_2023.svg/960px-Trivago_logo_2023.svg.png?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=thumbnail'],
    ['nama' => 'Agoda',       'logo' => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a4/Agoda_logo_2019.svg/3840px-Agoda_logo_2019.svg.png?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=thumbnail'],
    ['nama' => 'tiket.com',   'logo' => 'https://upload.wikimedia.org/wikipedia/commons/4/4d/Tiket.com_logo.png?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=original'],
    ['nama' => 'Expedia',     'logo' => 'https://upload.wikimedia.org/wikipedia/commons/3/3b/Expedia_Logo_2023.svg?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=original'],
    ['nama' => 'Trip.com',    'logo' => 'https://upload.wikimedia.org/wikipedia/commons/f/f2/Trip-logo-h-default-lg.png?utm_source=id.wikipedia.org&utm_campaign=index&utm_content=originals'],
];
?>
<div class="container position-relative" style="margin-top: -36px; z-index: 5; max-width: 1020px;">
    <div class="bg-white border rounded-4 px-4 py-3 shadow-sm">
        <div class="search-partner-footer border-0 p-0 m-0">
            <?php foreach ($mitra_logos as $m): ?>
                <span class="partner-logo-slot" title="<?= htmlspecialchars($m['nama']) ?>">
                    <img src="<?= htmlspecialchars($m['logo']) ?>"
                         alt="<?= htmlspecialchars($m['nama']) ?>"
                         class="partner-logo-img">
                </span>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- PENJELASAN KENAPA JADI MITRA + ALUR KEMITRAAN -->
<section id="tentang-mitra" class="container my-5" style="max-width: 1020px;">
    <div class="row g-4 align-items-center mb-5">
        <div class="col-12 col-lg-5">
            <div style="width: 34px; height: 4px; background: var(--bedly-coral); border-radius: 4px;" class="mb-3"></div>
            <h2 class="h3 fw-bold mb-3" style="color: #0F172A;">
                <?= $lang === 'en' ? 'Why Partner with bedly.?' : 'Mengapa Bergabung dengan bedly.?' ?>
            </h2>
            <p class="text-muted small mb-0" style="line-height: 1.7;">
                <?= $lang === 'en'
                    ? 'bedly. connects accommodation owners directly with verified guests. You control room pricing, view bookings in real time, and receive payouts directly to your bank account.'
                    : 'Platform bedly. membantu pemilik akomodasi mengelola tarif, menjangkau tamu terverifikasi, serta menerima pencairan dana langsung ke rekening bisnis dengan sistem komisi 15% yang jelas.' ?>
            </p>
        </div>
        <div class="col-12 col-lg-7">
            <div class="row g-3">
                <div class="col-6 col-md-4">
                    <div class="bg-white border rounded-4 p-3 h-100">
                        <div class="fs-2 fw-bold" style="color: #0F172A;">4.9 <span style="color: #C59B27;">&#9733;</span></div>
                        <div class="small fw-semibold text-dark">Rating Kepuasan Mitra</div>
                        <div class="text-muted" style="font-size: 0.76rem;">Dukungan admin responsif lewat chat bantuan.</div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="bg-white border rounded-4 p-3 h-100">
                        <div class="fs-2 fw-bold" style="color: var(--bedly-navy);">15%</div>
                        <div class="small fw-semibold text-dark">Komisi Transparan</div>
                        <div class="text-muted" style="font-size: 0.76rem;">Tanpa biaya pendaftaran atau biaya tersembunyi.</div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="bg-white border rounded-4 p-3 h-100">
                        <div class="fs-2 fw-bold" style="color: var(--bedly-coral);">5 Step</div>
                        <div class="small fw-semibold text-dark">Alur Tayang Cepat</div>
                        <div class="text-muted" style="font-size: 0.76rem;">Langsung aktif setelah disetujui Market Manager.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Penjelasan Alur 5 Langkah -->
    <div class="bg-white border rounded-4 p-4 mb-5">
        <h3 class="h6 fw-bold mb-3" style="color: var(--bedly-navy);">
            Alur Pendaftaran Mitra Akomodasi (Hotel, Vila, Apartemen, Homestay)
        </h3>
        <div class="row g-3 small">
            <div class="col-12 col-md-4 col-lg">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="fw-bold text-dark mb-1">1. Buat Akun Mitra</div>
                    <div class="text-muted">Masuk atau daftar akun terverifikasi Anda di bedly.</div>
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="fw-bold text-dark mb-1">2. Detail Properti</div>
                    <div class="text-muted">Isi tipe akomodasi, fasilitas, lokasi, harga &amp; foto properti.</div>
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="fw-bold text-dark mb-1">3. Siapkan Dokumen</div>
                    <div class="text-muted">Lampirkan No. KTP pemilik, rekening bank &amp; NIB/izin usaha.</div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="fw-bold text-dark mb-1">4. Verifikasi Admin</div>
                    <div class="text-muted">Market Manager meninjau data &amp; kesepakatan komisi.</div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="fw-bold text-dark mb-1">5. Tayang di Aplikasi</div>
                    <div class="text-muted">Setelah disetujui, properti langsung aktif dan bisa dipesan.</div>
                </div>
            </div>
        </div>
    </div>
</section>

<main class="container mb-5" style="max-width: 1020px;">
    <?php if ($success): ?>
        <div class="alert alert-success rounded-3"><i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger rounded-3"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- FORM PENDAFTARAN MITRA -->
    <section id="form-mitra" class="bg-white border rounded-4 p-4 p-md-5 shadow-sm mb-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-4 border-bottom">
            <div>
                <h2 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);">Formulir Pendaftaran Mitra Properti</h2>
                <p class="small text-muted mb-0">Lengkapi data properti dan dokumen legalitas untuk proses verifikasi.</p>
            </div>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-2">Komisi Standar: 15%</span>
        </div>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <div class="text-center py-4">
                <i class="bi bi-person-lock fs-1 text-muted"></i>
                <h3 class="h5 fw-bold mt-2">Masuk untuk Mendaftarkan Properti</h3>
                <p class="small text-muted mb-3">Langkah 1 alur mitra: silakan masuk atau buat akun bedly. terlebih dahulu.</p>
                <a href="login.php?redirect=mitra.php" class="btn btn-coral rounded-pill px-4">Masuk Sekarang</a>
                <a href="register.php" class="btn btn-outline-dark rounded-pill px-4 ms-2">Daftar Akun</a>
            </div>
        <?php else: ?>
            <form method="POST" action="mitra.php" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <div class="col-12">
                    <h3 class="h6 fw-bold text-uppercase text-muted mb-0" style="letter-spacing:0.04em;">1. Detail Properti</h3>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold">Nama Properti *</label>
                    <input type="text" name="nama_properti" class="form-control" placeholder="Contoh: Villa Serenity Ubud" required>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold">Tipe Properti *</label>
                    <select name="tipe_properti" class="form-select">
                        <option value="Hotel">Hotel</option>
                        <option value="Villa">Villa</option>
                        <option value="Apartemen">Apartemen</option>
                        <option value="Homestay">Homestay</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold">Bintang *</label>
                    <select name="bintang" class="form-select">
                        <option value="5">5 Bintang</option>
                        <option value="4" selected>4 Bintang</option>
                        <option value="3">3 Bintang</option>
                        <option value="2">2 Bintang</option>
                        <option value="1">1 Bintang</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Kota / Destinasi *</label>
                    <input type="text" name="kota" class="form-control" placeholder="Contoh: Bali" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Harga per Malam (Rp) *</label>
                    <input type="number" name="harga_per_malam" class="form-control" min="100000" step="10000" value="850000" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">URL Foto Properti</label>
                    <input type="url" name="gambar" class="form-control" placeholder="https://...">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold">Alamat Lengkap *</label>
                    <input type="text" name="alamat" class="form-control" placeholder="Jl. Raya Ubud No. 88..." required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold">Fasilitas (pisahkan dengan koma) *</label>
                    <input type="text" name="fasilitas" class="form-control" value="Kolam Renang, WiFi Gratis, Sarapan, Parkir" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Deskripsi Properti *</label>
                    <textarea name="deskripsi" class="form-control" rows="2" placeholder="Jelaskan keunggulan properti dan tipe kamar yang tersedia..." required></textarea>
                </div>

                <div class="col-12 mt-4">
                    <h3 class="h6 fw-bold text-uppercase text-muted mb-0" style="letter-spacing:0.04em;">2. Dokumen &amp; Pencairan Dana Mitra</h3>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Nama Pemilik / Penanggung Jawab *</label>
                    <input type="text" name="nama_pemilik" class="form-control" value="<?= htmlspecialchars($_SESSION['user_nama'] ?? '') ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Email Bisnis *</label>
                    <input type="email" name="email_bisnis" class="form-control" placeholder="owner@hotelanda.com" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">No. HP / WhatsApp *</label>
                    <input type="text" name="no_hp" class="form-control" placeholder="0812xxxxxxxx" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">No. KTP Pemilik (16 Digit) *</label>
                    <input type="text" name="no_ktp" class="form-control" placeholder="3275xxxxxxxxxxxx" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Bank &amp; No. Rekening Pencairan *</label>
                    <div class="input-group">
                        <input type="text" name="nama_bank" class="form-control" placeholder="BCA" style="max-width: 100px;" required>
                        <input type="text" name="no_rekening" class="form-control" placeholder="No. Rekening" required>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">No. NIB / Izin Usaha (Opsional)</label>
                    <input type="text" name="izin_usaha" class="form-control" placeholder="NIB-xxxxxxxxxx">
                </div>

                <div class="col-12 mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <small class="text-muted">Dengan mengirim, Anda menyetujui verifikasi Market Manager &amp; komisi 15% per pemesanan.</small>
                    <button type="submit" name="submit_mitra" value="1" class="btn btn-coral rounded-pill px-5 py-2 fw-semibold">
                        <i class="bi bi-send-check me-1"></i>Kirim Pengajuan Mitra
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <!-- RIWAYAT PENGAJUAN MITRA SAYA -->
    <?php if (isset($_SESSION['user_id'])): ?>
        <section id="riwayat-mitra">
            <h2 class="h5 fw-bold mb-3" style="color: var(--bedly-navy);">Status Pengajuan &amp; Properti Mitra Saya</h2>
            <?php if (empty($my_apps)): ?>
                <div class="bg-white border rounded-4 p-4 text-center small text-muted">
                    Anda belum pernah mengajukan properti mitra.
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($my_apps as $app):
                        $st = $app['status'];
                        $badgeCls = $st === 'Disetujui'
                            ? 'bg-success-subtle text-success border border-success-subtle'
                            : ($st === 'Ditolak'
                                ? 'bg-danger-subtle text-danger border border-danger-subtle'
                                : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle');
                    ?>
                        <div class="bg-white border rounded-4 p-3 p-md-4 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div class="d-flex gap-3 align-items-center">
                                <img src="<?= htmlspecialchars($app['gambar']) ?>" alt="<?= htmlspecialchars($app['nama_properti']) ?>"
                                     class="rounded-3 object-fit-cover" style="width:74px;height:74px;">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge <?= $badgeCls ?> rounded-pill"><?= htmlspecialchars($st) ?></span>
                                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($app['tipe_properti']) ?></span>
                                    </div>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($app['nama_properti']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($app['kota']) ?> &middot; <?= rupiah($app['harga_per_malam']) ?>/malam</div>
                                    <?php if (!empty($app['catatan_admin'])): ?>
                                        <div class="small text-secondary mt-1"><strong>Catatan Admin:</strong> <?= htmlspecialchars($app['catatan_admin']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div>
                                <?php if ($st === 'Disetujui' && !empty($app['hotel_id'])): ?>
                                    <a href="detail.php?id=<?= (int)$app['hotel_id'] ?>" class="btn btn-navy btn-sm rounded-pill px-3">
                                        <i class="bi bi-box-arrow-up-right me-1"></i>Lihat di Aplikasi
                                    </a>
                                <?php else: ?>
                                    <span class="small text-muted">Diajukan <?= date('d M Y', strtotime($app['created_at'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<script>
(function () {
    const el = document.getElementById('partnerDynamicText');
    if (!el) return;
    const words = <?= json_encode($lang === 'en'
        ? ['More Guests', 'Higher Bookings', 'Global Travelers', 'Better Revenue']
        : ['Lebih Banyak Tamu', 'Pemesanan Setiap Hari', 'Wisatawan Nusantara', 'Pendapatan Maksimal']) ?>;
    let idx = 0;
    setInterval(() => {
        el.classList.add('is-changing');
        setTimeout(() => {
            idx = (idx + 1) % words.length;
            el.textContent = words[idx];
            el.classList.remove('is-changing');
        }, 320);
    }, 2800);
})();
</script>

<?php include 'footer.php'; ?>
