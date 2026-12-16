<?php
require_once __DIR__ . '/_auth.php';
ensure_bedly_features_schema($koneksi);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_id'], $_POST['decision'])) {
    if (!admin_verify_csrf()) {
        admin_set_flash('Token keamanan tidak valid.', 'danger');
    } else {
        $app_id   = (int)$_POST['app_id'];
        $decision = $_POST['decision'];
        $catatan  = trim($_POST['catatan_admin'] ?? '');

        $st = mysqli_prepare($koneksi, "SELECT * FROM partner_applications WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($st, 'i', $app_id);
        mysqli_stmt_execute($st);
        $app = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

        if ($app && $app['status'] === 'Menunggu Verifikasi') {
            if ($decision === 'approve') {
                $harga     = (int)$app['harga_per_malam'];
                $hargaAsli = (int)round($harga * 1.2);
                $rating    = 8.8;
                $ulasan    = 1;

                $insH = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO hotels (nama_hotel, kota, alamat, bintang, harga_per_malam, harga_asli, rating, jumlah_ulasan, fasilitas, deskripsi, gambar)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param(
                    $insH,
                    'sssiidissss',
                    $app['nama_properti'],
                    $app['kota'],
                    $app['alamat'],
                    $app['bintang'],
                    $harga,
                    $hargaAsli,
                    $rating,
                    $ulasan,
                    $app['fasilitas'],
                    $app['deskripsi'],
                    $app['gambar']
                );
                if (mysqli_stmt_execute($insH)) {
                    $new_hotel_id = mysqli_insert_id($koneksi);
                    $note = $catatan !== '' ? $catatan : 'Properti & dokumen terverifikasi. Tayang di aplikasi bedly.';
                    $upd = mysqli_prepare($koneksi, "UPDATE partner_applications SET status = 'Disetujui', catatan_admin = ?, hotel_id = ? WHERE id = ?");
                    mysqli_stmt_bind_param($upd, 'sii', $note, $new_hotel_id, $app_id);
                    mysqli_stmt_execute($upd);
                    admin_set_flash("Properti {$app['nama_properti']} berhasil disetujui dan langsung tayang di aplikasi!", 'success');
                }
            } elseif ($decision === 'reject') {
                $note = $catatan !== '' ? $catatan : 'Dokumen atau data properti belum lengkap.';
                $upd = mysqli_prepare($koneksi, "UPDATE partner_applications SET status = 'Ditolak', catatan_admin = ? WHERE id = ?");
                mysqli_stmt_bind_param($upd, 'si', $note, $app_id);
                mysqli_stmt_execute($upd);
                admin_set_flash("Pengajuan {$app['nama_properti']} ditolak.", 'warning');
            }
        }
    }
    header('Location: mitra.php');
    exit;
}

$apps = mysqli_fetch_all(
    mysqli_query(
        $koneksi,
        "SELECT p.*, u.nama AS user_nama, u.email AS user_email
         FROM partner_applications p
         JOIN users u ON p.user_id = u.id
         ORDER BY FIELD(p.status, 'Menunggu Verifikasi', 'Disetujui', 'Ditolak'), p.created_at DESC"
    ),
    MYSQLI_ASSOC
);

$page_title = 'Verifikasi Mitra Properti – Admin bedly.';
include __DIR__ . '/_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);">
            <i class="bi bi-briefcase me-2"></i>Verifikasi Mitra Akomodasi (Market Manager)
        </h1>
        <p class="small text-muted mb-0">Tinjau dokumen &amp; detail properti mitra. Jika disetujui, properti otomatis tayang di aplikasi.</p>
    </div>
</div>

<?php if (empty($apps)): ?>
    <div class="bg-white border rounded-4 p-5 text-center text-muted small">
        Belum ada pengajuan properti mitra yang masuk.
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($apps as $a):
            $st = $a['status'];
            $badgeCls = $st === 'Disetujui'
                ? 'bg-success-subtle text-success border border-success-subtle'
                : ($st === 'Ditolak'
                    ? 'bg-danger-subtle text-danger border border-danger-subtle'
                    : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle');
        ?>
            <div class="bg-white border rounded-4 p-4 shadow-sm">
                <div class="row g-3 align-items-center">
                    <div class="col-12 col-md-2">
                        <img src="<?= htmlspecialchars($a['gambar']) ?>" alt="<?= htmlspecialchars($a['nama_properti']) ?>"
                             class="w-100 rounded-3 object-fit-cover" style="height: 110px;">
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="badge <?= $badgeCls ?> rounded-pill"><?= htmlspecialchars($st) ?></span>
                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($a['tipe_properti']) ?></span>
                            <span class="small text-muted">Komisi <?= (int)$a['komisi_persen'] ?>%</span>
                        </div>
                        <h2 class="h6 fw-bold mb-1" style="color: var(--bedly-navy);"><?= htmlspecialchars($a['nama_properti']) ?></h2>
                        <div class="small text-muted mb-2">
                            <?= htmlspecialchars($a['alamat']) ?>, <?= htmlspecialchars($a['kota']) ?> &middot;
                            <strong class="text-dark"><?= rupiah($a['harga_per_malam']) ?>/malam</strong>
                        </div>
                        <div class="small bg-light rounded-3 p-2 border">
                            <div><strong>Pemilik:</strong> <?= htmlspecialchars($a['nama_pemilik']) ?> (<?= htmlspecialchars($a['no_hp']) ?> / <?= htmlspecialchars($a['email_bisnis']) ?>)</div>
                            <div><strong>KTP:</strong> <?= htmlspecialchars($a['no_ktp']) ?> &middot; <strong>Rekening:</strong> <?= htmlspecialchars($a['nama_bank'] . ' ' . $a['no_rekening']) ?></div>
                            <?php if (!empty($a['izin_usaha'])): ?>
                                <div><strong>Izin Usaha:</strong> <?= htmlspecialchars($a['izin_usaha']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <?php if ($st === 'Menunggu Verifikasi'): ?>
                            <form method="POST" action="mitra.php" class="d-flex flex-column gap-2">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                <input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>">
                                <input type="text" name="catatan_admin" class="form-control form-control-sm" placeholder="Catatan verifikasi (opsional)...">
                                <div class="d-flex gap-2">
                                    <button type="submit" name="decision" value="approve" class="btn btn-success btn-sm flex-grow-1 fw-semibold">
                                        <i class="bi bi-check-circle me-1"></i>Setujui &amp; Tayangkan
                                    </button>
                                    <button type="submit" name="decision" value="reject" class="btn btn-outline-danger btn-sm fw-semibold">
                                        <i class="bi bi-x-circle me-1"></i>Tolak
                                    </button>
                                </div>
                            </form>
                        <?php elseif ($st === 'Disetujui' && !empty($a['hotel_id'])): ?>
                            <div class="small text-success fw-semibold mb-2"><i class="bi bi-check-circle-fill me-1"></i>Sudah tayang di aplikasi</div>
                            <a href="../detail.php?id=<?= (int)$a['hotel_id'] ?>" target="_blank" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                                <i class="bi bi-box-arrow-up-right me-1"></i>Lihat Properti
                            </a>
                        <?php else: ?>
                            <div class="small text-danger fw-semibold">Ditolak: <?= htmlspecialchars($a['catatan_admin'] ?? '-') ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/_footer.php'; ?>
