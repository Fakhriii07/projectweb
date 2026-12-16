<?php
require_once __DIR__ . '/_auth.php';
ensure_bedly_features_schema($koneksi);

$selected_uid = (int)($_GET['uid'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_thread_uid'])) {
    if (!admin_verify_csrf()) {
        admin_redirect('bantuan.php', 'Token sesi tidak valid.', 'danger');
    }
    $target_uid = (int)$_POST['delete_thread_uid'];
    if ($target_uid > 0) {
        $del = mysqli_prepare($koneksi, "DELETE FROM support_chats WHERE user_id = ?");
        mysqli_stmt_bind_param($del, 'i', $target_uid);
        mysqli_stmt_execute($del);
    }
    admin_redirect('bantuan.php', $lang === 'en' ? 'Conversation deleted.' : 'Seluruh percakapan berhasil dihapus.', 'success');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_msg_id'])) {
    $thread_uid = (int)($_POST['thread_uid'] ?? 0);
    $back = $thread_uid > 0 ? ('bantuan.php?uid=' . $thread_uid) : 'bantuan.php';
    if (!admin_verify_csrf()) {
        admin_redirect($back, 'Token sesi tidak valid.', 'danger');
    }
    $msg_id = (int)$_POST['delete_msg_id'];
    if ($msg_id > 0) {
        $del = mysqli_prepare($koneksi, "DELETE FROM support_chats WHERE id = ?");
        mysqli_stmt_bind_param($del, 'i', $msg_id);
        mysqli_stmt_execute($del);
    }
    admin_redirect($back, $lang === 'en' ? 'Message deleted.' : 'Pesan berhasil dihapus.', 'success');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_uid'], $_POST['message'])) {
    if (!admin_verify_csrf()) {
        admin_set_flash('Token sesi tidak valid.', 'danger');
    } else {
        $target_uid = (int)$_POST['reply_uid'];
        $msg = trim($_POST['message']);
        if ($target_uid > 0 && $msg !== '') {
            $adm_name = $current_admin['nama'] ?? 'Admin bedly.';
            $ins = mysqli_prepare(
                $koneksi,
                "INSERT INTO support_chats (user_id, sender_role, sender_name, message, is_read) VALUES (?, 'admin', ?, ?, 0)"
            );
            mysqli_stmt_bind_param($ins, 'iss', $target_uid, $adm_name, $msg);
            mysqli_stmt_execute($ins);
            header('Location: bantuan.php?uid=' . $target_uid);
            exit;
        }
    }
}

$threads_sql = "SELECT u.id, u.nama, u.email,
                       MAX(c.created_at) AS last_at,
                       SUM(CASE WHEN c.sender_role = 'user' AND c.is_read = 0 THEN 1 ELSE 0 END) AS unread_count
                FROM support_chats c
                JOIN users u ON c.user_id = u.id
                GROUP BY u.id, u.nama, u.email
                ORDER BY last_at DESC";
$threads = mysqli_fetch_all(mysqli_query($koneksi, $threads_sql), MYSQLI_ASSOC);

if ($selected_uid === 0 && !empty($threads)) {
    $selected_uid = (int)$threads[0]['id'];
}

$active_messages = [];
$active_user = null;
if ($selected_uid > 0) {
    $uSt = mysqli_prepare($koneksi, "SELECT id, nama, email FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($uSt, 'i', $selected_uid);
    mysqli_stmt_execute($uSt);
    $active_user = mysqli_fetch_assoc(mysqli_stmt_get_result($uSt));

    $mk = mysqli_prepare($koneksi, "UPDATE support_chats SET is_read = 1 WHERE user_id = ? AND sender_role = 'user' AND is_read = 0");
    mysqli_stmt_bind_param($mk, 'i', $selected_uid);
    mysqli_stmt_execute($mk);

    $mSt = mysqli_prepare($koneksi, "SELECT id, sender_role, sender_name, message, created_at FROM support_chats WHERE user_id = ? ORDER BY id ASC");
    mysqli_stmt_bind_param($mSt, 'i', $selected_uid);
    mysqli_stmt_execute($mSt);
    $active_messages = mysqli_fetch_all(mysqli_stmt_get_result($mSt), MYSQLI_ASSOC);
}

$page_title = ($lang === 'en' ? 'Support Chat' : 'Chat Bantuan') . ' – Admin bedly.';
include __DIR__ . '/_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);">
            <i class="bi bi-chat-dots me-2"></i><?= $lang === 'en' ? 'Customer Support Inbox' : 'Kotak Masuk Chat Bantuan' ?>
        </h1>
        <p class="small text-muted mb-0">Balas pesan pelanggan secara langsung dari panel admin.</p>
    </div>
</div>

<div class="row g-3">

    <div class="col-12 col-lg-4">
        <div class="bg-white border rounded-4 overflow-hidden shadow-sm">
            <div class="p-3 border-bottom fw-bold small text-uppercase text-muted">
                Percakapan Pelanggan (<?= count($threads) ?>)
            </div>
            <div class="list-group list-group-flush" style="max-height: 460px; overflow-y: auto;">
                <?php if (empty($threads)): ?>
                    <div class="p-4 text-center small text-muted">Belum ada pesan masuk dari pelanggan.</div>
                <?php else: ?>
                    <?php foreach ($threads as $th): ?>
                        <a href="bantuan.php?uid=<?= (int)$th['id'] ?>"
                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= (int)$th['id'] === $selected_uid ? 'active' : '' ?>">
                            <div class="text-truncate me-2">
                                <div class="fw-semibold small"><?= htmlspecialchars($th['nama']) ?></div>
                                <div class="opacity-75 text-truncate" style="font-size:0.74rem;"><?= htmlspecialchars($th['email']) ?></div>
                            </div>
                            <?php if ((int)$th['unread_count'] > 0): ?>
                                <span class="badge rounded-pill bg-danger"><?= (int)$th['unread_count'] ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="bg-white border rounded-4 overflow-hidden shadow-sm">
            <?php if ($active_user): ?>
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
                    <div>
                        <div class="fw-bold small text-dark"><?= htmlspecialchars($active_user['nama']) ?></div>
                        <div class="text-muted" style="font-size:0.76rem;"><?= htmlspecialchars($active_user['email']) ?></div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="bantuan.php?uid=<?= $selected_uid ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                            <i class="bi bi-arrow-clockwise me-1"></i>Refresh
                        </a>
                        <form method="POST" action="bantuan.php" class="d-inline"
                              data-confirm="<?= htmlspecialchars($lang === 'en' ? 'Delete this entire conversation permanently?' : 'Hapus seluruh riwayat chat dengan pelanggan ini?') ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                            <input type="hidden" name="delete_thread_uid" value="<?= $selected_uid ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                                <i class="bi bi-trash me-1"></i><?= $lang === 'en' ? 'Delete Chat' : 'Hapus Chat' ?>
                            </button>
                        </form>
                    </div>
                </div>

                <div id="adminChatBox" class="p-4 d-flex flex-column gap-3" style="height: 360px; overflow-y: auto; background: #F8FAFC;">
                    <?php foreach ($active_messages as $m):
                        $isAdm = $m['sender_role'] === 'admin';
                    ?>
                        <div class="d-flex flex-column <?= $isAdm ? 'align-items-end' : 'align-items-start' ?>">
                            <div class="small text-muted mb-1 d-flex align-items-center gap-2" style="font-size:0.72rem;">
                                <span>
                                    <?= $isAdm ? '<strong>Admin</strong>' : htmlspecialchars($active_user['nama']) ?>
                                    &middot; <?= date('d M H:i', strtotime($m['created_at'])) ?>
                                </span>
                                <form method="POST" action="bantuan.php?uid=<?= $selected_uid ?>" class="d-inline"
                                      data-confirm="<?= htmlspecialchars($lang === 'en' ? 'Delete this message?' : 'Hapus pesan ini?') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                    <input type="hidden" name="delete_msg_id" value="<?= (int)$m['id'] ?>">
                                    <input type="hidden" name="thread_uid" value="<?= $selected_uid ?>">
                                    <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none" style="font-size:0.75rem;" title="<?= $lang === 'en' ? 'Delete message' : 'Hapus pesan' ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                            <div class="px-3 py-2 rounded-4 small shadow-sm"
                                 style="max-width:78%; <?= $isAdm ? 'background:var(--bedly-navy);color:#fff;' : 'background:#fff;border:1px solid #E2E8F0;' ?>">
                                <?= nl2br(htmlspecialchars($m['message'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <form method="POST" action="bantuan.php?uid=<?= $selected_uid ?>" class="p-3 border-top d-flex gap-2">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                    <input type="hidden" name="reply_uid" value="<?= $selected_uid ?>">
                    <input type="text" name="message" class="form-control rounded-pill px-4" placeholder="Tulis balasan untuk pelanggan..." required>
                    <button type="submit" class="btn btn-coral rounded-pill px-4 fw-semibold">
                        <i class="bi bi-send-fill me-1"></i>Balas
                    </button>
                </form>
            <?php else: ?>
                <div class="p-5 text-center text-muted small">Pilih percakapan di sebelah kiri untuk mulai membalas.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const acb = document.getElementById('adminChatBox');
if (acb) acb.scrollTop = acb.scrollHeight;
</script>

<?php include __DIR__ . '/_footer.php'; ?>
