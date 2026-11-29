<?php
$cb_lang = $_SESSION['lang'] ?? 'id';
$cb_name = $_SESSION['user_nama'] ?? '';

$cb_t = [
    'fab_label'   => $cb_lang === 'en' ? 'Help' : 'Bantuan',
    'title'       => $cb_lang === 'en' ? 'bedly. Assistant' : 'Asisten bedly.',
    'subtitle'    => $cb_lang === 'en' ? 'Online • Instant help' : 'Online • Siap membantu',
    'reset_title' => $cb_lang === 'en' ? 'Reset conversation' : 'Mulai ulang chat',
    'close_title' => $cb_lang === 'en' ? 'Close' : 'Tutup',
    'placeholder' => $cb_lang === 'en' ? 'Ask about hotels, promos, or BDL code...' : 'Tanya hotel, promo, atau kode BDL...',
    'greeting'    => $cb_lang === 'en'
        ? ('Hi' . ($cb_name !== '' ? ' ' . $cb_name : '') . '! I am the bedly. virtual assistant. Choose a topic below or type your question.')
        : ('Halo' . ($cb_name !== '' ? ' ' . $cb_name : '') . '! Saya asisten virtual bedly. Pilih topik cepat di bawah atau ketik pertanyaanmu.'),
    'quick_chips' => $cb_lang === 'en'
        ? ['How to book', 'Promo code', 'Payment methods', 'Hotel recommendations', 'My bookings']
        : ['Cara pesan hotel', 'Kode promo', 'Metode pembayaran', 'Rekomendasi hotel', 'Cek pesanan saya'],
    'err_conn'    => $cb_lang === 'en'
        ? 'Sorry, could not reach the assistant right now. Please try again.'
        : 'Maaf, koneksi ke asisten sedang terganggu. Silakan coba lagi.',
];
?>

<style>
.bedly-chat-fab {
    position: fixed;
    right: 22px;
    bottom: 22px;
    z-index: 1040;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    background-color: var(--bedly-navy);
    color: #ffffff;
    border: 0;
    border-radius: 50px;
    padding: 0.68rem 1.15rem;
    font-weight: 700;
    font-size: 0.9rem;
    box-shadow: 0 8px 24px rgba(24, 36, 66, 0.28);
    cursor: pointer;
    transition: transform 0.2s ease, background-color 0.2s ease;
}
.bedly-chat-fab:hover {
    background-color: var(--bedly-navy-light);
    transform: translateY(-2px);
}
.bedly-chat-fab .fab-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: var(--bedly-coral);
    display: inline-block;
}

.bedly-chat-box {
    position: fixed;
    right: 22px;
    bottom: 80px;
    z-index: 1040;
    width: 360px;
    max-width: calc(100vw - 24px);
    height: 490px;
    max-height: calc(100vh - 105px);
    background: #ffffff;
    border: 1px solid var(--bedly-border);
    border-radius: 16px;
    box-shadow: 0 14px 40px rgba(10, 17, 33, 0.18);
    display: none;
    flex-direction: column;
    overflow: hidden;
}
.bedly-chat-box.open {
    display: flex;
    animation: bedlyChatPop 0.2s ease;
}
@keyframes bedlyChatPop {
    from { opacity: 0; transform: translateY(10px) scale(0.98); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

.bedly-chat-head {
    background: var(--bedly-navy);
    color: #ffffff;
    padding: 0.85rem 1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}
.bedly-chat-avatar {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 1rem;
    flex-shrink: 0;
}
.bedly-chat-head-btn {
    background: transparent;
    border: 0;
    color: rgba(255, 255, 255, 0.78);
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.bedly-chat-head-btn:hover {
    background: rgba(255, 255, 255, 0.12);
    color: #ffffff;
}

.bedly-chat-body {
    flex: 1;
    overflow-y: auto;
    padding: 0.9rem;
    background: #F8F9FA;
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
}
.cb-msg {
    max-width: 86%;
    padding: 0.6rem 0.85rem;
    border-radius: 13px;
    font-size: 0.85rem;
    line-height: 1.48;
    white-space: pre-line;
    word-break: break-word;
}
.cb-msg.bot {
    align-self: flex-start;
    background: #ffffff;
    color: #1F2937;
    border: 1px solid var(--bedly-border);
    border-bottom-left-radius: 4px;
}
.cb-msg.user {
    align-self: flex-end;
    background: var(--bedly-coral);
    color: #ffffff;
    border-bottom-right-radius: 4px;
}

.cb-cards {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
    max-width: 90%;
    align-self: flex-start;
}
.cb-card-link {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
    background: #ffffff;
    border: 1px solid var(--bedly-border);
    border-radius: 10px;
    padding: 0.55rem 0.75rem;
    text-decoration: none;
    color: var(--bedly-navy);
    transition: border-color 0.15s ease, background-color 0.15s ease;
}
.cb-card-link:hover {
    border-color: var(--bedly-coral);
    background: #FFF6F5;
    color: var(--bedly-navy);
}
.cb-card-title {
    font-weight: 700;
    font-size: 0.82rem;
}
.cb-card-sub {
    font-size: 0.74rem;
    color: #6B7280;
}
.cb-card-badge {
    font-size: 0.7rem;
    font-weight: 700;
    background: #F3F4F6;
    color: var(--bedly-navy);
    padding: 0.18rem 0.45rem;
    border-radius: 6px;
    white-space: nowrap;
}

.cb-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
    margin-top: 0.15rem;
}
.cb-chip {
    background: #ffffff;
    border: 1px solid #CBD2D9;
    border-radius: 50px;
    padding: 0.28rem 0.7rem;
    font-size: 0.76rem;
    font-weight: 600;
    color: var(--bedly-navy);
    cursor: pointer;
    transition: all 0.15s ease;
}
.cb-chip:hover {
    border-color: var(--bedly-coral);
    color: var(--bedly-coral);
    background: #FFF6F5;
}

.cb-typing {
    align-self: flex-start;
    background: #ffffff;
    border: 1px solid var(--bedly-border);
    border-radius: 13px;
    border-bottom-left-radius: 4px;
    padding: 0.5rem 0.85rem;
    display: inline-flex;
    gap: 4px;
    align-items: center;
}
.cb-typing span {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #9CA3AF;
    animation: cbBounce 1.1s infinite ease-in-out;
}
.cb-typing span:nth-child(2) { animation-delay: 0.15s; }
.cb-typing span:nth-child(3) { animation-delay: 0.3s; }
@keyframes cbBounce {
    0%, 80%, 100% { transform: scale(0.7); opacity: 0.45; }
    40% { transform: scale(1); opacity: 1; }
}

.bedly-chat-foot {
    padding: 0.65rem 0.75rem;
    background: #ffffff;
    border-top: 1px solid var(--bedly-border);
    display: flex;
    gap: 0.45rem;
    align-items: center;
}
.bedly-chat-foot input {
    font-size: 0.86rem;
}

@media (max-width: 575.98px) {
    .bedly-chat-fab {
        right: 14px;
        bottom: 14px;
    }
    .bedly-chat-box {
        right: 12px;
        bottom: 68px;
        height: 440px;
    }
}
@media print {
    .bedly-chat-fab,
    .bedly-chat-box {
        display: none !important;
    }
}
</style>

<button type="button" class="bedly-chat-fab" id="bedlyChatFab" aria-label="<?= htmlspecialchars($cb_t['fab_label']) ?>">
    <i class="bi bi-chat-dots-fill"></i>
    <span><?= htmlspecialchars($cb_t['fab_label']) ?></span>
    <span class="fab-dot"></span>
</button>

<div class="bedly-chat-box" id="bedlyChatBox" role="dialog" aria-label="<?= htmlspecialchars($cb_t['title']) ?>">
    <div class="bedly-chat-head">
        <div class="d-flex align-items-center gap-2">
            <div class="bedly-chat-avatar">
                b<span style="color: var(--bedly-coral);">.</span>
            </div>
            <div>
                <div class="fw-bold" style="font-size: 0.92rem; line-height: 1.2;"><?= htmlspecialchars($cb_t['title']) ?></div>
                <div style="font-size: 0.72rem; color: rgba(255,255,255,0.78);">
                    <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#4ade80;margin-right:4px;"></span><?= htmlspecialchars($cb_t['subtitle']) ?>
                </div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-1">
            <button type="button" class="bedly-chat-head-btn" id="bedlyChatReset" title="<?= htmlspecialchars($cb_t['reset_title']) ?>">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
            <button type="button" class="bedly-chat-head-btn" id="bedlyChatClose" title="<?= htmlspecialchars($cb_t['close_title']) ?>">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>

    <div class="bedly-chat-body" id="bedlyChatBody"></div>

    <form class="bedly-chat-foot" id="bedlyChatForm" autocomplete="off">
        <input type="text" class="form-control form-control-sm rounded-3" id="bedlyChatInput"
               placeholder="<?= htmlspecialchars($cb_t['placeholder']) ?>" maxlength="300">
        <button type="submit" class="btn btn-coral btn-sm rounded-3 px-3 py-2" aria-label="Send">
            <i class="bi bi-send-fill"></i>
        </button>
    </form>
</div>

<script>
(() => {
    const LANG        = <?= json_encode($cb_lang) ?>;
    const USER_KEY    = <?= json_encode((string)($_SESSION['user_id'] ?? 'guest')) ?>;
    const GREETING    = <?= json_encode($cb_t['greeting']) ?>;
    const QUICK_CHIPS = <?= json_encode($cb_t['quick_chips']) ?>;
    const ERR_CONN    = <?= json_encode($cb_t['err_conn']) ?>;
    const STORE_KEY   = 'bedly_chat_history_' + LANG + '_' + USER_KEY;
    const OPEN_KEY    = 'bedly_chat_open';

    const fab   = document.getElementById('bedlyChatFab');
    const box   = document.getElementById('bedlyChatBox');
    const body  = document.getElementById('bedlyChatBody');
    const form  = document.getElementById('bedlyChatForm');
    const input = document.getElementById('bedlyChatInput');
    const close = document.getElementById('bedlyChatClose');
    const reset = document.getElementById('bedlyChatReset');

    let history = [];
    try {
        const saved = sessionStorage.getItem(STORE_KEY);
        history = saved ? JSON.parse(saved) : [];
    } catch (e) {
        history = [];
    }
    if (!Array.isArray(history) || history.length === 0) {
        history = [{ role: 'bot', text: GREETING, cards: [], suggestions: QUICK_CHIPS }];
    }

    function saveHistory() {
        try {
            sessionStorage.setItem(STORE_KEY, JSON.stringify(history.slice(-24)));
        } catch (e) {}
    }

    function renderAll() {
        body.innerHTML = '';
        history.forEach((item, idx) => {
            const msgEl = document.createElement('div');
            msgEl.className = 'cb-msg ' + (item.role === 'user' ? 'user' : 'bot');
            msgEl.textContent = item.text;
            body.appendChild(msgEl);

            if (Array.isArray(item.cards) && item.cards.length > 0) {
                const cardsWrap = document.createElement('div');
                cardsWrap.className = 'cb-cards';
                item.cards.forEach(c => {
                    const a = document.createElement('a');
                    a.className = 'cb-card-link';
                    a.href = c.url || '#';

                    const info = document.createElement('div');
                    const title = document.createElement('div');
                    title.className = 'cb-card-title';
                    title.textContent = c.title || '';
                    const sub = document.createElement('div');
                    sub.className = 'cb-card-sub';
                    sub.textContent = c.sub || '';
                    info.appendChild(title);
                    info.appendChild(sub);

                    const badge = document.createElement('span');
                    badge.className = 'cb-card-badge';
                    badge.textContent = c.badge || '';

                    a.appendChild(info);
                    a.appendChild(badge);
                    cardsWrap.appendChild(a);
                });
                body.appendChild(cardsWrap);
            }

            if (idx === history.length - 1 && Array.isArray(item.suggestions) && item.suggestions.length > 0) {
                const chipsWrap = document.createElement('div');
                chipsWrap.className = 'cb-chips';
                item.suggestions.forEach(label => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'cb-chip';
                    btn.textContent = label;
                    btn.addEventListener('click', () => sendMessage(label));
                    chipsWrap.appendChild(btn);
                });
                body.appendChild(chipsWrap);
            }
        });
        body.scrollTop = body.scrollHeight;
    }

    function showTyping() {
        const el = document.createElement('div');
        el.className = 'cb-typing';
        el.id = 'bedlyTyping';
        el.innerHTML = '<span></span><span></span><span></span>';
        body.appendChild(el);
        body.scrollTop = body.scrollHeight;
    }

    async function sendMessage(text) {
        const clean = text.trim();
        if (!clean) return;

        history.push({ role: 'user', text: clean });
        saveHistory();
        renderAll();
        input.value = '';
        showTyping();

        try {
            const res  = await fetch('chatbot_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: clean }),
            });
            const data = await res.json();
            await new Promise(r => setTimeout(r, 260));

            history.push({
                role: 'bot',
                text: data.reply || ERR_CONN,
                cards: Array.isArray(data.cards) ? data.cards : [],
                suggestions: Array.isArray(data.suggestions) ? data.suggestions : [],
            });
        } catch (err) {
            history.push({ role: 'bot', text: ERR_CONN, cards: [], suggestions: QUICK_CHIPS });
        }

        saveHistory();
        renderAll();
    }

    function toggleBox(open) {
        box.classList.toggle('open', open);
        try { sessionStorage.setItem(OPEN_KEY, open ? '1' : '0'); } catch (e) {}
        if (open) {
            renderAll();
            setTimeout(() => input.focus(), 120);
        }
    }

    fab.addEventListener('click', () => toggleBox(!box.classList.contains('open')));
    close.addEventListener('click', () => toggleBox(false));
    reset.addEventListener('click', () => {
        history = [{ role: 'bot', text: GREETING, cards: [], suggestions: QUICK_CHIPS }];
        saveHistory();
        renderAll();
    });

    form.addEventListener('submit', e => {
        e.preventDefault();
        sendMessage(input.value);
    });

    renderAll();
    try {
        if (sessionStorage.getItem(OPEN_KEY) === '1') {
            toggleBox(true);
        }
    } catch (e) {}
})();
</script>
