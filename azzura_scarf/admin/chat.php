<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Live Chat';
include 'admin-header.php';
?>

<style>
/* ── Admin Chat Layout ── */
.chat-admin-wrap   { display:flex; height:calc(100vh - 70px); overflow:hidden; }
.chat-sidebar      { width:300px; flex-shrink:0; border-right:1px solid var(--border); overflow-y:auto; background:var(--white); display:flex; flex-direction:column; }
.chat-main         { flex:1; display:flex; flex-direction:column; min-width:0; background:var(--cream); }
.chat-sess-item    { padding:.9rem 1rem; border-bottom:1px solid var(--border); cursor:pointer; transition:.2s; position:relative; }
.chat-sess-item:hover { background:var(--blush); }
.chat-sess-item.active { background:var(--blush); border-left:3px solid var(--primary); }
.chat-sess-item.unread-highlight { background:rgba(92,138,114,.07); }
.chat-unread-badge { position:absolute; top:.8rem; right:.8rem; background:var(--rose); color:#fff; border-radius:50%; width:20px; height:20px; font-size:.7rem; font-weight:700; display:flex; align-items:center; justify-content:center; }
.chat-msg-area     { flex:1; overflow-y:auto; padding:1.25rem; display:flex; flex-direction:column; gap:.6rem; }
.chat-bubble       { max-width:72%; padding:.6rem 1rem; border-radius:16px; font-size:.88rem; line-height:1.5; word-break:break-word; }
.chat-bubble.user  { background:#fff; border:1px solid var(--border); border-bottom-left-radius:4px; align-self:flex-start; }
.chat-bubble.admin { background:var(--primary); color:#fff; border-bottom-right-radius:4px; align-self:flex-end; }
.chat-bubble-wrap  { display:flex; flex-direction:column; }
.chat-bubble-wrap.admin { align-items:flex-end; }
.chat-time         { font-size:.68rem; color:var(--text-muted); margin-top:2px; padding:0 .3rem; }
.chat-input-bar    { padding:.85rem 1rem; border-top:1px solid var(--border); background:var(--white); display:flex; gap:.5rem; }
.chat-input-bar textarea { flex:1; resize:none; border:1.5px solid var(--border); border-radius:10px; padding:.5rem .85rem; font-size:.88rem; outline:none; max-height:100px; }
.chat-input-bar textarea:focus { border-color:var(--primary); }
.chat-send-btn     { background:var(--primary); color:#fff; border:none; border-radius:10px; padding:0 1.1rem; cursor:pointer; font-size:1.1rem; transition:.2s; flex-shrink:0; }
.chat-send-btn:hover { opacity:.85; }
.chat-header-bar   { padding:.85rem 1.25rem; border-bottom:1px solid var(--border); background:var(--white); display:flex; justify-content:space-between; align-items:center; }
.chat-empty        { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; color:var(--text-muted); gap:.5rem; }
.chat-sidebar-header { padding:.85rem 1rem; border-bottom:1px solid var(--border); background:var(--blush); }
.status-dot        { width:8px; height:8px; border-radius:50%; flex-shrink:0; }
.status-dot.open   { background:#2ecc71; }
.status-dot.closed { background:var(--border); }

/* Nexus dark */
html.nexus-dark .chat-sidebar { background:#131F2E; border-color:#1E3448; }
html.nexus-dark .chat-main    { background:#0D1520; }
html.nexus-dark .chat-sess-item:hover { background:#1A2A3A; }
html.nexus-dark .chat-sess-item.active { background:#1A2A3A; border-left-color:#00C9A7; }
html.nexus-dark .chat-bubble.user  { background:#131F2E; border-color:#1E3448; color:#E8F0F5; }
html.nexus-dark .chat-bubble.admin { background:#00C9A7; color:#0D1520; }
html.nexus-dark .chat-input-bar    { background:#131F2E; border-color:#1E3448; }
html.nexus-dark .chat-input-bar textarea { background:#0D1520; border-color:#1E3448; color:#E8F0F5; }
html.nexus-dark .chat-header-bar   { background:#131F2E; border-color:#1E3448; }
html.nexus-dark .chat-sidebar-header { background:#111827; }
</style>

<div class="chat-admin-wrap">

    <!-- SIDEBAR: daftar sesi -->
    <div class="chat-sidebar">
        <div class="chat-sidebar-header">
            <div class="fw-semibold" style="color:var(--primary);font-size:.9rem"><i class="bi bi-chat-dots me-2"></i>Live Chat</div>
            <div class="text-muted" style="font-size:.75rem" id="totalSessions">Memuat sesi...</div>
        </div>
        <div id="sessionList" style="flex:1;overflow-y:auto">
            <div class="text-center py-4 text-muted" style="font-size:.85rem">
                <div class="spinner-border spinner-border-sm mb-2"></div><br>Memuat...
            </div>
        </div>
    </div>

    <!-- MAIN: area chat -->
    <div class="chat-main" id="chatMain">
        <div class="chat-empty" id="chatEmpty">
            <i class="bi bi-chat-square-dots" style="font-size:3.5rem;opacity:.2"></i>
            <span style="font-size:.95rem">Pilih sesi chat dari kiri</span>
            <span style="font-size:.8rem">untuk mulai membalas pelanggan</span>
        </div>
        <div id="chatConversation" style="display:none;flex:1;flex-direction:column;overflow:hidden">
            <div class="chat-header-bar" id="chatHeaderBar">
                <div class="d-flex align-items-center gap-2">
                    <div id="chatHeaderAvatar" style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.9rem"></div>
                    <div>
                        <div class="fw-semibold" id="chatHeaderName" style="font-size:.9rem"></div>
                        <div class="text-muted" id="chatHeaderEmail" style="font-size:.75rem"></div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span id="chatStatusBadge" class="badge" style="font-size:.72rem"></span>
                    <button class="btn btn-sm" id="toggleStatusBtn"
                            style="font-size:.75rem;border:1px solid var(--border);background:transparent"
                            onclick="toggleStatus()">Tutup Sesi</button>
                </div>
            </div>
            <div class="chat-msg-area" id="adminMsgArea"></div>
            <div class="chat-input-bar" id="adminInputBar">
                <textarea id="adminMsgInput" rows="1" placeholder="Ketik balasan..." onkeydown="adminEnterSend(event)"></textarea>
                <button class="chat-send-btn" onclick="adminSend()"><i class="bi bi-send-fill"></i></button>
            </div>
        </div>
    </div>

</div>

<script>
const ADMIN_API = '<?= APP_URL ?>/admin/chat-api.php';
let activeSessId = null;
let lastMsgId    = 0;
let pollTimer    = null;
let sessRefreshTimer = null;

// ── Load session list ─────────────────────────────────────────────────────
function loadSessions() {
    fetch(ADMIN_API + '?action=sessions')
        .then(r => r.json())
        .then(d => {
            if (!d.ok) return;
            const total = d.sessions.length;
            document.getElementById('totalSessions').textContent = total + ' sesi';
            const list = document.getElementById('sessionList');

            if (total === 0) {
                list.innerHTML = '<div class="text-center py-4 text-muted" style="font-size:.82rem">Belum ada sesi chat</div>';
                return;
            }

            list.innerHTML = d.sessions.map(s => {
                const initials = (s.guest_name||'P').charAt(0).toUpperCase();
                const lastMsg  = s.last_msg ? s.last_msg.substring(0,40)+(s.last_msg.length>40?'…':'') : 'Belum ada pesan';
                const unread   = parseInt(s.unread||0);
                const time     = new Date(s.last_message).toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'});
                return `<div class="chat-sess-item ${s.id==activeSessId?'active':''} ${unread>0?'unread-highlight':''}"
                             onclick="openSession(${s.id})" data-id="${s.id}">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;font-weight:700;font-size:.8rem;display:flex;align-items:center;justify-content:center;flex-shrink:0">${initials}</div>
                        <div style="flex:1;min-width:0">
                            <div class="fw-semibold" style="font-size:.82rem;color:var(--text-dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${s.guest_name||'Pelanggan'}</div>
                            <div style="font-size:.7rem;color:var(--text-muted)">${time}</div>
                        </div>
                        <div class="status-dot ${s.status}"></div>
                    </div>
                    <div style="font-size:.75rem;color:var(--text-muted);padding-left:40px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${lastMsg}</div>
                    ${unread>0?`<div class="chat-unread-badge">${unread>9?'9+':unread}</div>`:''}
                </div>`;
            }).join('');
        });
}

// ── Open session ──────────────────────────────────────────────────────────
function openSession(id) {
    activeSessId = id;
    lastMsgId    = 0;
    clearInterval(pollTimer);

    document.getElementById('chatEmpty').style.display = 'none';
    const conv = document.getElementById('chatConversation');
    conv.style.display = 'flex';

    // Load messages
    fetch(`${ADMIN_API}?action=messages&session_id=${id}&last_id=0`)
        .then(r => r.json())
        .then(d => {
            if (!d.ok) return;
            const s = d.session;

            // Header
            document.getElementById('chatHeaderAvatar').textContent = (s.guest_name||'P').charAt(0).toUpperCase();
            document.getElementById('chatHeaderName').textContent   = s.guest_name || 'Pelanggan';
            document.getElementById('chatHeaderEmail').textContent  = s.guest_email || (s.user_id ? 'Member' : 'Tamu');
            updateStatusBadge(s.status);

            // Disable input if closed
            const inp = document.getElementById('adminMsgInput');
            const btn = document.querySelector('.chat-send-btn');
            inp.disabled = s.status === 'closed';
            btn.disabled = s.status === 'closed';
            inp.placeholder = s.status === 'closed' ? 'Sesi ditutup' : 'Ketik balasan...';

            // Messages
            renderMessages(d.messages);

            // Start polling
            pollTimer = setInterval(() => pollMessages(), 2500);
            loadSessions(); // refresh sidebar
        });
}

function updateStatusBadge(status) {
    const badge = document.getElementById('chatStatusBadge');
    const btn   = document.getElementById('toggleStatusBtn');
    if (status === 'open') {
        badge.textContent = '● Aktif';
        badge.style.background = '#d1f0e0'; badge.style.color = '#0a5c30';
        btn.textContent = 'Tutup Sesi';
    } else {
        badge.textContent = '○ Ditutup';
        badge.style.background = '#f8d7da'; badge.style.color = '#842029';
        btn.textContent = 'Buka Sesi';
    }
}

// ── Render messages ───────────────────────────────────────────────────────
function renderMessages(msgs) {
    const area = document.getElementById('adminMsgArea');
    area.innerHTML = '';
    msgs.forEach(m => appendMessage(m));
    area.scrollTop = area.scrollHeight;
    if (msgs.length > 0) lastMsgId = Math.max(...msgs.map(m => m.id));
}

function appendMessage(m) {
    const area    = document.getElementById('adminMsgArea');
    const isAdmin = m.sender === 'admin';
    const t       = new Date(m.created_at);
    const time    = t.toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'});

    const wrap = document.createElement('div');
    wrap.className = 'chat-bubble-wrap ' + (isAdmin ? 'admin' : 'user');
    wrap.innerHTML = `<div class="chat-bubble ${m.sender}">${escHtml(m.message)}</div>
                      <div class="chat-time">${isAdmin?'Admin · ':''} ${time}</div>`;
    area.appendChild(wrap);
    area.scrollTop = area.scrollHeight;
}

// ── Poll for new messages ─────────────────────────────────────────────────
function pollMessages() {
    if (!activeSessId) return;
    fetch(`${ADMIN_API}?action=messages&session_id=${activeSessId}&last_id=${lastMsgId}`)
        .then(r => r.json())
        .then(d => {
            if (!d.ok) return;
            d.messages.forEach(m => {
                appendMessage(m);
                if (m.id > lastMsgId) lastMsgId = m.id;
            });
            if (d.messages.length > 0) loadSessions();
        });
}

// ── Admin send ────────────────────────────────────────────────────────────
function adminSend() {
    const inp = document.getElementById('adminMsgInput');
    const msg = inp.value.trim();
    if (!msg || !activeSessId) return;

    const fd = new FormData();
    fd.append('action','send');
    fd.append('session_id', activeSessId);
    fd.append('message', msg);

    inp.value = '';
    inp.style.height = '';

    fetch(ADMIN_API, {method:'POST', body:fd})
        .then(r => r.json())
        .then(d => { if (d.ok) pollMessages(); });
}

function adminEnterSend(e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); adminSend(); }
}

// ── Toggle status ─────────────────────────────────────────────────────────
function toggleStatus() {
    if (!activeSessId) return;
    const fd = new FormData();
    fd.append('action','toggle_status');
    fd.append('session_id', activeSessId);
    fetch(ADMIN_API, {method:'POST', body:fd})
        .then(r => r.json())
        .then(d => { if (d.ok) openSession(activeSessId); });
}

// ── Textarea auto-resize ──────────────────────────────────────────────────
document.getElementById('adminMsgInput').addEventListener('input', function(){
    this.style.height = '';
    this.style.height = Math.min(this.scrollHeight, 100) + 'px';
});

function escHtml(t) {
    return t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;').replace(/\n/g,'<br>');
}

// ── Init ──────────────────────────────────────────────────────────────────
loadSessions();
sessRefreshTimer = setInterval(loadSessions, 5000);
</script>

<?php include 'admin-footer.php'; ?>
