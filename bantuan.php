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

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=bantuan.php');
    exit;
}

$uid       = (int)$_SESSION['user_id'];
$user_nama = $_SESSION['user_nama'] ?? 'Pelanggan';
$error     = '';

// Tandai pesan admin sudah dibaca
$markRead = mysqli_prepare($koneksi, "UPDATE support_chats SET is_read = 1 WHERE user_id = ? AND sender_role = 'admin' AND is_read = 0");
mysqli_stmt_bind_param($markRead, 'i', $uid);
mysqli_stmt_execute($markRead);

// Kirim pesan baru ke admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    if (!bedly_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = $lang === 'en' ? 'Invalid session token. Please refresh.' : 'Sesi tidak valid. Silakan muat ulang halaman.';
    } else {
        $msg = trim($_POST['message']);
        if ($msg !== '') {
            $ins = mysqli_prepare(
                $koneksi,
                "INSERT INTO support_chats (user_id, sender_role, sender_name, message, is_read) VALUES (?, 'user', ?, ?, 0)"
            );
            mysqli_stmt_bind_param($ins, 'iss', $uid, $user_nama, $msg);
            mysqli_stmt_execute($ins);
            if (!isset($_GET['ajax'])) {
                header('Location: bantuan.php');
                exit;
            }
        }
    }
}

$stmt = mysqli_prepare($koneksi, "SELECT id, sender_role, sender_name, message, created_at FROM support_chats WHERE user_id = ? ORDER BY id ASC");
mysqli_stmt_bind_param($stmt, 'i', $uid);
mysqli_stmt_execute($stmt);
$messages = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json');
    echo json_encode(['messages' => $messages]);
    exit;
}

$csrf_token = bedly_csrf_token();
$page_title = ($lang === 'en' ? 'Help & Admin Support' : 'Pusat Bantuan & Chat Admin') . ' – bedly.';
include 'navbar.php';
?>

<main class="container my-4" style="max-width: 860px;">
    <div class="mb-3">
        <h1 class="h4 fw-bold mb-1" style="color: var(--bedly-navy);">
            <?= $lang === 'en' ? 'Customer Support Chat' : 'Chat Bantuan Admin bedly.' ?>
        </h1>
        <p class="small text-muted mb-0">
            <?= $lang === 'en' ? 'Direct live chat with our Admin team for booking, payment, or partner inquiries.' : 'Terhubung langsung dengan tim Admin kami untuk kendala pesanan, pembayaran, maupun kemitraan.' ?>
        </p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger small rounded-3"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bg-white border rounded-4 shadow-sm overflow-hidden">
        <!-- Quick Topic Chips -->
        <div class="px-4 py-3 border-bottom bg-light d-flex flex-wrap align-items-center gap-2">
            <span class="small text-muted fw-semibold me-1"><?= $lang === 'en' ? 'Quick topics:' : 'Topik cepat:' ?></span>
            <?php
            $topics = $lang === 'en'
                ? ['Payment issue', 'Booking cancellation', 'Account verification', 'Partner registration']
                : ['Kendala pembayaran', 'Pembatalan pesanan', 'Verifikasi email akun', 'Pendaftaran mitra properti'];
            foreach ($topics as $tp):
            ?>
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 quick-topic-btn"
                        data-topic="<?= htmlspecialchars($tp) ?>">
                    <?= htmlspecialchars($tp) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Chat Messages -->
        <div id="chatBox" class="p-4 d-flex flex-column gap-3" style="height: 400px; overflow-y: auto; background: #F8FAFC;">
            <?php if (empty($messages)): ?>
                <div class="text-center my-auto text-muted">
                    <i class="bi bi-chat-dots fs-1 d-block mb-2 opacity-50"></i>
                    <div class="fw-semibold text-dark mb-1"><?= $lang === 'en' ? 'Start a conversation with Admin' : 'Mulai percakapan dengan Admin' ?></div>
                    <div class="small"><?= $lang === 'en' ? 'Write your question below and our admin will reply here.' : 'Tulis pertanyaanmu di bawah, balasan admin akan muncul langsung di halaman ini.' ?></div>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $m):
                    $isUser = $m['sender_role'] === 'user';
                ?>
                    <div class="d-flex flex-column <?= $isUser ? 'align-items-end' : 'align-items-start' ?>">
                        <div class="small text-muted mb-1" style="font-size: 0.72rem;">
                            <?= $isUser ? htmlspecialchars($user_nama) : '<strong style="color:var(--bedly-navy);">Admin bedly.</strong>' ?>
                            &middot; <?= date('d M H:i', strtotime($m['created_at'])) ?>
                        </div>
                        <div class="px-3 py-2 rounded-4 small shadow-sm"
                             style="max-width: 78%; line-height: 1.5; <?= $isUser
                                 ? 'background: var(--bedly-navy); color: #ffffff; border-bottom-right-radius: 4px;'
                                 : 'background: #ffffff; color: #0F172A; border: 1px solid #E2E8F0; border-bottom-left-radius: 4px;' ?>">
                            <?= nl2br(htmlspecialchars($m['message'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Input Form -->
        <form method="POST" action="bantuan.php" id="chatForm" class="p-3 bg-white border-top d-flex gap-2 align-items-center">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="text" name="message" id="chatInput" class="form-control rounded-pill px-4 py-2"
                   placeholder="<?= $lang === 'en' ? 'Type a message to Admin...' : 'Tulis pesan ke Admin bedly...' ?>" required maxlength="1000">
            <button type="submit" class="btn btn-coral rounded-pill px-4 py-2 fw-semibold flex-shrink-0">
                <i class="bi bi-send-fill me-1"></i><?= $lang === 'en' ? 'Send' : 'Kirim' ?>
            </button>
        </form>
    </div>
</main>

<script>
(function () {
    const box = document.getElementById('chatBox');
    const input = document.getElementById('chatInput');
    if (box) box.scrollTop = box.scrollHeight;

    document.querySelectorAll('.quick-topic-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!input) return;
            input.value = 'Halo Admin, saya butuh bantuan terkait: ' + btn.getAttribute('data-topic') + '. ';
            input.focus();
        });
    });

    // Auto-refresh pesan tiap 5 detik agar balasan admin langsung tampil
    let lastCount = <?= count($messages) ?>;
    async function pollChats() {
        try {
            const res = await fetch('bantuan.php?ajax=1');
            if (!res.ok) return;
            const data = await res.json();
            if (!Array.isArray(data.messages) || data.messages.length === lastCount) return;
            lastCount = data.messages.length;
            box.innerHTML = data.messages.map((m) => {
                const isUser = m.sender_role === 'user';
                const esc = (s) => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
                const label = isUser ? <?= json_encode(htmlspecialchars($user_nama)) ?> : '<strong style="color:var(--bedly-navy);">Admin bedly.</strong>';
                const bubbleStyle = isUser
                    ? 'background: var(--bedly-navy); color: #ffffff; border-bottom-right-radius: 4px;'
                    : 'background: #ffffff; color: #0F172A; border: 1px solid #E2E8F0; border-bottom-left-radius: 4px;';
                return `<div class="d-flex flex-column ${isUser ? 'align-items-end' : 'align-items-start'}">
                    <div class="small text-muted mb-1" style="font-size:0.72rem;">${label} &middot; ${esc(m.created_at.slice(5,16))}</div>
                    <div class="px-3 py-2 rounded-4 small shadow-sm" style="max-width:78%;line-height:1.5;${bubbleStyle}">${esc(m.message)}</div>
                </div>`;
            }).join('');
            box.scrollTop = box.scrollHeight;
        } catch (e) {}
    }
    setInterval(pollChats, 5000);
})();
</script>

<?php include 'footer.php'; ?>
