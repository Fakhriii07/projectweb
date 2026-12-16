<?php
require_once __DIR__ . '/_auth.php';

$t = [
    'page_title'     => ($lang === 'en' ? 'Manage Hotels' : 'Kelola Hotel') . ' – Admin bedly.',
    'heading'        => $lang === 'en' ? 'Manage Hotels' : 'Kelola Hotel',
    'subheading'     => $lang === 'en' ? 'Add, edit, or delete hotel properties.' : 'Tambah, ubah, atau hapus daftar akomodasi hotel.',
    'add_btn'        => $lang === 'en' ? 'Add Hotel' : 'Tambah Hotel',
    'back_list'      => $lang === 'en' ? 'Back to Hotel List' : 'Kembali ke Daftar Hotel',
    'add_title'      => $lang === 'en' ? 'Add New Hotel' : 'Tambah Hotel Baru',
    'edit_title'     => $lang === 'en' ? 'Edit Hotel' : 'Edit Data Hotel',
    'search_ph'      => $lang === 'en' ? 'Search hotel name or city...' : 'Cari nama hotel atau kota...',
    'search_btn'     => $lang === 'en' ? 'Search' : 'Cari',
    'reset_btn'      => 'Reset',
    'name_lbl'       => $lang === 'en' ? 'Hotel Name' : 'Nama Hotel',
    'city_lbl'       => $lang === 'en' ? 'City' : 'Kota',
    'addr_lbl'       => $lang === 'en' ? 'Address' : 'Alamat Lengkap',
    'star_lbl'       => $lang === 'en' ? 'Stars (1–5)' : 'Bintang (1–5)',
    'rating_lbl'     => 'Rating (0–10)',
    'reviews_lbl'    => $lang === 'en' ? 'Reviews Count' : 'Jumlah Ulasan',
    'price_lbl'      => $lang === 'en' ? 'Price / Night (Rp)' : 'Harga / Malam (Rp)',
    'orig_price_lbl' => $lang === 'en' ? 'Original Price / Night (Rp)' : 'Harga Asli / Coret (Rp)',
    'fac_lbl'        => $lang === 'en' ? 'Amenities (comma-separated)' : 'Fasilitas (pisahkan dengan koma)',
    'fac_ph'         => 'Kolam Renang, WiFi Gratis, Sarapan, Parkir Gratis',
    'desc_lbl'       => $lang === 'en' ? 'Description' : 'Deskripsi Hotel',
    'img_url_lbl'    => $lang === 'en' ? 'Image URL or Path' : 'URL atau Path Gambar',
    'img_file_lbl'   => $lang === 'en' ? 'Or Upload Image (JPG/PNG/WEBP)' : 'Atau Upload Foto (JPG/PNG/WEBP)',
    'save_btn'       => $lang === 'en' ? 'Save Hotel' : 'Simpan Hotel',
    'cancel_btn'     => $lang === 'en' ? 'Cancel' : 'Batal',
    'col_hotel'      => 'Hotel',
    'col_city'       => $lang === 'en' ? 'City' : 'Kota',
    'col_rating'     => 'Rating',
    'col_price'      => $lang === 'en' ? 'Price / Night' : 'Harga / Malam',
    'col_action'     => $lang === 'en' ? 'Actions' : 'Aksi',
    'empty'          => $lang === 'en' ? 'No hotels found.' : 'Belum ada data hotel.',
    'confirm_del'    => $lang === 'en' ? 'Delete this hotel permanently?' : 'Hapus hotel ini secara permanen?',
    'err_csrf'       => $lang === 'en' ? 'Invalid security token. Please try again.' : 'Token keamanan tidak valid. Silakan coba lagi.',
    'err_required'   => $lang === 'en' ? 'Hotel name, city, address, and price are required.' : 'Nama hotel, kota, alamat, dan harga wajib diisi.',
    'err_img'        => $lang === 'en' ? 'Uploaded file must be a valid JPG, PNG, or WEBP image.' : 'File gambar harus berupa JPG, PNG, atau WEBP yang valid.',
    'err_has_book'   => $lang === 'en' ? 'Cannot delete hotel because it has existing bookings.' : 'Hotel tidak bisa dihapus karena masih memiliki riwayat pesanan.',
    'msg_added'      => $lang === 'en' ? 'Hotel added successfully.' : 'Hotel baru berhasil ditambahkan.',
    'msg_updated'    => $lang === 'en' ? 'Hotel updated successfully.' : 'Data hotel berhasil diperbarui.',
    'msg_deleted'    => $lang === 'en' ? 'Hotel deleted successfully.' : 'Hotel berhasil dihapus.',
];

$action  = $_GET['action'] ?? 'list';
$edit_id = (int)($_GET['id'] ?? 0);
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        admin_redirect('hotels.php', $t['err_csrf'], 'danger');
    }

    $post_act = $_POST['post_action'] ?? '';

    if ($post_act === 'delete') {
        $del_id = (int)($_POST['hotel_id'] ?? 0);
        if ($del_id > 0) {
            $chk = mysqli_prepare($koneksi, "SELECT COUNT(*) AS cnt FROM bookings WHERE hotel_id = ?");
            mysqli_stmt_bind_param($chk, 'i', $del_id);
            mysqli_stmt_execute($chk);
            $cnt = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($chk))['cnt'] ?? 0);

            if ($cnt > 0) {
                admin_redirect('hotels.php', $t['err_has_book'], 'danger');
            }

            $del_fav = mysqli_prepare($koneksi, "DELETE FROM favorites WHERE hotel_id = ?");
            mysqli_stmt_bind_param($del_fav, 'i', $del_id);
            mysqli_stmt_execute($del_fav);

            $del = mysqli_prepare($koneksi, "DELETE FROM hotels WHERE id = ?");
            mysqli_stmt_bind_param($del, 'i', $del_id);
            mysqli_stmt_execute($del);
            admin_redirect('hotels.php', $t['msg_deleted'], 'success');
        }
        admin_redirect('hotels.php');
    }

    if ($post_act === 'save') {
        $hid           = (int)($_POST['hotel_id'] ?? 0);
        $nama_hotel    = trim($_POST['nama_hotel'] ?? '');
        $kota          = trim($_POST['kota'] ?? '');
        $alamat        = trim($_POST['alamat'] ?? '');
        $bintang       = max(1, min(5, (int)($_POST['bintang'] ?? 4)));
        $rating        = max(0, min(10, (float)($_POST['rating'] ?? 8.5)));
        $jumlah_ulasan = max(0, (int)($_POST['jumlah_ulasan'] ?? 0));
        $harga         = max(0, (int)($_POST['harga_per_malam'] ?? 0));
        $harga_asli    = max(0, (int)($_POST['harga_asli'] ?? 0));
        $fasilitas     = trim($_POST['fasilitas'] ?? '');
        $deskripsi     = trim($_POST['deskripsi'] ?? '');
        $gambar        = trim($_POST['gambar'] ?? '');

        if ($harga_asli <= 0) {
            $harga_asli = $harga;
        }

        if (isset($_FILES['gambar_file']) && ($_FILES['gambar_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['gambar_file']['error'] === UPLOAD_ERR_OK) {
                $tmp_name = $_FILES['gambar_file']['tmp_name'];
                $ext      = strtolower(pathinfo($_FILES['gambar_file']['name'], PATHINFO_EXTENSION));
                $allowed  = ['jpg', 'jpeg', 'png', 'webp'];
                $img_info = @getimagesize($tmp_name);

                if (!$img_info || !in_array($ext, $allowed, true)) {
                    $error = $t['err_img'];
                } else {
                    $upload_dir = dirname(__DIR__) . '/uploads/hotels';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    $new_name = 'hotel_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                    if (move_uploaded_file($tmp_name, $upload_dir . '/' . $new_name)) {
                        $gambar = 'uploads/hotels/' . $new_name;
                    } else {
                        $error = $t['err_img'];
                    }
                }
            } else {
                $error = $t['err_img'];
            }
        }

        if ($error === '' && ($nama_hotel === '' || $kota === '' || $alamat === '' || $harga <= 0)) {
            $error = $t['err_required'];
        }

        if ($error === '') {
            if ($hid > 0) {
                $upd = mysqli_prepare(
                    $koneksi,
                    "UPDATE hotels
                     SET nama_hotel = ?, kota = ?, alamat = ?, deskripsi = ?, fasilitas = ?, bintang = ?, rating = ?, jumlah_ulasan = ?, harga_per_malam = ?, harga_asli = ?, gambar = ?
                     WHERE id = ?"
                );
                mysqli_stmt_bind_param(
                    $upd,
                    'sssssidiiisi',
                    $nama_hotel, $kota, $alamat, $deskripsi, $fasilitas,
                    $bintang, $rating, $jumlah_ulasan, $harga, $harga_asli, $gambar, $hid
                );
                mysqli_stmt_execute($upd);
                admin_redirect('hotels.php', $t['msg_updated'], 'success');
            } else {
                $ins = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO hotels (nama_hotel, kota, alamat, deskripsi, fasilitas, bintang, rating, jumlah_ulasan, harga_per_malam, harga_asli, gambar)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param(
                    $ins,
                    'sssssidiiis',
                    $nama_hotel, $kota, $alamat, $deskripsi, $fasilitas,
                    $bintang, $rating, $jumlah_ulasan, $harga, $harga_asli, $gambar
                );
                mysqli_stmt_execute($ins);
                admin_redirect('hotels.php', $t['msg_added'], 'success');
            }
        } else {
            $action  = $hid > 0 ? 'edit' : 'add';
            $edit_id = $hid;
        }
    }
}

$form_hotel = [
    'id'              => $edit_id,
    'nama_hotel'      => $_POST['nama_hotel'] ?? '',
    'kota'            => $_POST['kota'] ?? '',
    'alamat'          => $_POST['alamat'] ?? '',
    'deskripsi'       => $_POST['deskripsi'] ?? '',
    'fasilitas'       => $_POST['fasilitas'] ?? 'WiFi Gratis, Parkir Gratis, Resepsionis 24 Jam',
    'bintang'         => (int)($_POST['bintang'] ?? 4),
    'rating'          => (float)($_POST['rating'] ?? 8.8),
    'jumlah_ulasan'   => (int)($_POST['jumlah_ulasan'] ?? 100),
    'harga_per_malam' => (int)($_POST['harga_per_malam'] ?? 500000),
    'harga_asli'      => (int)($_POST['harga_asli'] ?? 650000),
    'gambar'          => $_POST['gambar'] ?? '',
];

if ($action === 'edit' && $edit_id > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $st = mysqli_prepare($koneksi, "SELECT * FROM hotels WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($st, 'i', $edit_id);
    mysqli_stmt_execute($st);
    $found = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if (!$found) {
        admin_redirect('hotels.php');
    }
    $form_hotel = $found;
}

$q      = trim($_GET['q'] ?? '');
$hotels = [];
if ($action === 'list') {
    if ($q !== '') {
        $like = "%{$q}%";
        $st = mysqli_prepare($koneksi, "SELECT * FROM hotels WHERE nama_hotel LIKE ? OR kota LIKE ? ORDER BY id DESC");
        mysqli_stmt_bind_param($st, 'ss', $like, $like);
        mysqli_stmt_execute($st);
        $hotels = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
    } else {
        $res = mysqli_query($koneksi, "SELECT * FROM hotels ORDER BY id DESC");
        $hotels = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    }
}

$page_title = $t['page_title'];
include __DIR__ . '/_header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="mb-3">
        <a href="hotels.php" class="text-decoration-none small fw-semibold" style="color: var(--bedly-navy);">
            <i class="bi bi-arrow-left me-1"></i><?= $t['back_list'] ?>
        </a>
        <h1 class="h4 fw-bold mt-2 mb-0" style="color: var(--bedly-navy);">
            <?= $action === 'edit' ? $t['edit_title'] : $t['add_title'] ?>
        </h1>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small rounded-3">
            <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="hotels.php" enctype="multipart/form-data" class="bg-white border rounded-4 p-4">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
        <input type="hidden" name="post_action" value="save">
        <input type="hidden" name="hotel_id" value="<?= (int)($form_hotel['id'] ?? $edit_id) ?>">

        <div class="row g-3">
            <div class="col-12 col-md-8">
                <label class="form-label small fw-semibold"><?= $t['name_lbl'] ?> <span class="text-danger">*</span></label>
                <input type="text" name="nama_hotel" class="form-control" value="<?= htmlspecialchars($form_hotel['nama_hotel']) ?>" required>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold"><?= $t['city_lbl'] ?> <span class="text-danger">*</span></label>
                <input type="text" name="kota" class="form-control" value="<?= htmlspecialchars($form_hotel['kota']) ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold"><?= $t['addr_lbl'] ?> <span class="text-danger">*</span></label>
                <input type="text" name="alamat" class="form-control" value="<?= htmlspecialchars($form_hotel['alamat']) ?>" required>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold"><?= $t['star_lbl'] ?></label>
                <select name="bintang" class="form-select">
                    <?php for ($s = 5; $s >= 1; $s--): ?>
                        <option value="<?= $s ?>" <?= (int)$form_hotel['bintang'] === $s ? 'selected' : '' ?>><?= $s ?> ★</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold"><?= $t['rating_lbl'] ?></label>
                <input type="number" step="0.1" min="0" max="10" name="rating" class="form-control" value="<?= htmlspecialchars((string)$form_hotel['rating']) ?>">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold"><?= $t['reviews_lbl'] ?></label>
                <input type="number" min="0" name="jumlah_ulasan" class="form-control" value="<?= (int)$form_hotel['jumlah_ulasan'] ?>">
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold"><?= $t['price_lbl'] ?> <span class="text-danger">*</span></label>
                <input type="number" min="1000" step="1000" name="harga_per_malam" class="form-control" value="<?= (int)$form_hotel['harga_per_malam'] ?>" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold"><?= $t['orig_price_lbl'] ?></label>
                <input type="number" min="0" step="1000" name="harga_asli" class="form-control" value="<?= (int)$form_hotel['harga_asli'] ?>">
            </div>

            <div class="col-12">
                <label class="form-label small fw-semibold"><?= $t['fac_lbl'] ?></label>
                <input type="text" name="fasilitas" class="form-control" placeholder="<?= htmlspecialchars($t['fac_ph']) ?>" value="<?= htmlspecialchars($form_hotel['fasilitas']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold"><?= $t['desc_lbl'] ?></label>
                <textarea name="deskripsi" class="form-control" rows="3"><?= htmlspecialchars($form_hotel['deskripsi']) ?></textarea>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold"><?= $t['img_url_lbl'] ?></label>
                <input type="text" name="gambar" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($form_hotel['gambar']) ?>">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold"><?= $t['img_file_lbl'] ?></label>
                <input type="file" name="gambar_file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 pt-3 mt-4 border-top">
            <a href="hotels.php" class="btn btn-outline-secondary py-2 px-4 rounded-3"><?= $t['cancel_btn'] ?></a>
            <button type="submit" class="btn btn-coral py-2 px-4 rounded-3">
                <i class="bi bi-check-lg me-1"></i><?= $t['save_btn'] ?>
            </button>
        </div>
    </form>

<?php else: ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);"><?= $t['heading'] ?></h1>
            <p class="text-muted small mb-0"><?= $t['subheading'] ?></p>
        </div>
        <a href="hotels.php?action=add" class="btn btn-coral py-2 px-4 rounded-3">
            <i class="bi bi-plus-lg me-1"></i><?= $t['add_btn'] ?>
        </a>
    </div>

    <form method="GET" action="hotels.php" class="bg-white border rounded-4 p-3 mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <input type="text" name="q" class="form-control" placeholder="<?= htmlspecialchars($t['search_ph']) ?>" value="<?= htmlspecialchars($q) ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-coral py-2 px-4 rounded-3"><?= $t['search_btn'] ?></button>
            </div>
            <?php if ($q !== ''): ?>
                <div class="col-auto">
                    <a href="hotels.php" class="btn btn-outline-secondary py-2 px-3 rounded-3"><?= $t['reset_btn'] ?></a>
                </div>
            <?php endif; ?>
        </div>
    </form>

    <div class="bg-white border rounded-4 overflow-hidden">
        <?php if (empty($hotels)): ?>
            <div class="p-5 text-center text-muted small"><?= $t['empty'] ?></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 admin-table">
                    <thead>
                        <tr>
                            <th class="ps-4"><?= $t['col_hotel'] ?></th>
                            <th><?= $t['col_city'] ?></th>
                            <th><?= $t['col_rating'] ?></th>
                            <th><?= $t['col_price'] ?></th>
                            <th class="text-end pe-4"><?= $t['col_action'] ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hotels as $h):
                            $img = admin_img_src($h['gambar'] ?? '');
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if ($img !== ''): ?>
                                            <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($h['nama_hotel']) ?>"
                                                 class="rounded-3 object-fit-cover flex-shrink-0" style="width: 56px; height: 44px;">
                                        <?php else: ?>
                                            <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center flex-shrink-0 text-muted" style="width: 56px; height: 44px;">
                                                <i class="bi bi-image"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold" style="color: var(--bedly-navy);"><?= htmlspecialchars($h['nama_hotel']) ?></div>
                                            <div class="small text-warning" style="font-size: 0.72rem;">
                                                <?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$h['bintang']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($h['kota']) ?></td>
                                <td>
                                    <span class="rating-pill"><?= number_format((float)$h['rating'], 1) ?></span>
                                    <span class="small text-muted ms-1">(<?= number_format((int)$h['jumlah_ulasan']) ?>)</span>
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-bold" style="color: var(--bedly-green);"><?= rupiah($h['harga_per_malam']) ?></div>
                                    <?php if ((int)$h['harga_asli'] > (int)$h['harga_per_malam']): ?>
                                        <div class="price-strike"><?= rupiah($h['harga_asli']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a href="../detail.php?id=<?= (int)$h['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 me-1" title="Lihat">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="hotels.php?action=edit&id=<?= (int)$h['id'] ?>" class="btn btn-sm btn-navy rounded-3 me-1" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="hotels.php" class="d-inline" data-confirm="<?= htmlspecialchars($t['confirm_del']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                        <input type="hidden" name="post_action" value="delete">
                                        <input type="hidden" name="hotel_id" value="<?= (int)$h['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/_footer.php'; ?>
