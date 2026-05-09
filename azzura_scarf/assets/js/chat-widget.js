/* ============================================================
   Azzura Scarf — Chat Widget (User Side)
   ============================================================ */
(function () {
    'use strict';

    const APP_URL   = document.querySelector('meta[name="app-url"]')?.content || '';
    const API       = APP_URL + '/chat.php';
    const POLL_MS   = 2500;

    let state = {
        open:      false,
        inited:    false,
        started:   false,   // user sudah isi nama (kalau guest)
        sessionId: null,
        lastId:    0,
        pollTimer: null,
        unread:    0,
    };

    // ── Build Widget HTML ─────────────────────────────────────────────────
    function buildWidget() {
        const el = document.createElement('div');
        el.id = 'azzChatRoot';
        el.innerHTML = `
<style>
#azzChatRoot *{box-sizing:border-box;font-family:inherit}
#azzChatBtn{position:fixed;bottom:24px;right:24px;width:54px;height:54px;border-radius:50%;
    background:linear-gradient(135deg,var(--primary,#5C8A72),var(--accent,#85A290));
    color:#fff;border:none;cursor:pointer;z-index:9998;
    box-shadow:0 4px 20px rgba(92,138,114,.4);transition:all .3s cubic-bezier(.4,0,.2,1);
    display:flex;align-items:center;justify-content:center;font-size:1.3rem}
#azzChatBtn:hover{transform:scale(1.08);box-shadow:0 6px 28px rgba(92,138,114,.55)}
#azzChatUnread{position:absolute;top:-4px;right:-4px;background:#e74c3c;color:#fff;
    border-radius:50%;width:20px;height:20px;font-size:.68rem;font-weight:700;
    display:none;align-items:center;justify-content:center;border:2px solid #fff}

#azzChatBox{position:fixed;bottom:90px;right:24px;width:340px;height:480px;
    background:#fff;border-radius:18px;box-shadow:0 20px 60px rgba(0,0,0,.15);
    z-index:9999;display:none;flex-direction:column;overflow:hidden;
    border:1px solid rgba(92,138,114,.15);
    animation:azzSlideUp .3s cubic-bezier(.4,0,.2,1)}
@keyframes azzSlideUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}

/* Nexus dark compat */
html.nexus-dark #azzChatBox{background:#131F2E;border-color:#1E3448;box-shadow:0 20px 60px rgba(0,0,0,.5)}
html.nexus-dark #azzMsgArea{background:#0D1520}
html.nexus-dark .azz-bubble.user-bubble{background:#1A2A3A;border-color:#1E3448;color:#E8F0F5}
html.nexus-dark #azzInputBar{background:#131F2E;border-color:#1E3448}
html.nexus-dark #azzTextInput{background:#0D1520;border-color:#1E3448;color:#E8F0F5}
html.nexus-dark .azz-info-box{background:#0D1520;border-color:#1E3448}
html.nexus-dark .azz-info-box input{background:#131F2E;border-color:#1E3448;color:#E8F0F5}

#azzHeader{background:linear-gradient(135deg,var(--primary,#5C8A72),var(--accent,#85A290));
    padding:1rem 1.1rem;color:#fff;display:flex;align-items:center;gap:.75rem;flex-shrink:0}
#azzHeader .azz-avatar{width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.25);
    display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
#azzHeader .azz-title{font-weight:700;font-size:.95rem;line-height:1.2}
#azzHeader .azz-subtitle{font-size:.72rem;opacity:.85}
#azzHeader .azz-close{margin-left:auto;background:none;border:none;color:#fff;
    cursor:pointer;font-size:1.1rem;opacity:.8;line-height:1;padding:4px;flex-shrink:0}
#azzHeader .azz-close:hover{opacity:1}

/* Info form (sebelum mulai chat) */
.azz-info-box{padding:1.25rem;flex:1;display:flex;flex-direction:column;gap:.75rem;overflow-y:auto}
.azz-info-box h6{font-size:.9rem;font-weight:700;color:var(--primary,#5C8A72);margin:0}
.azz-info-box p{font-size:.8rem;color:#888;margin:0}
.azz-info-box input{width:100%;padding:.5rem .75rem;border:1.5px solid #ddd;border-radius:8px;
    font-size:.85rem;outline:none;transition:.2s}
.azz-info-box input:focus{border-color:var(--primary,#5C8A72)}
.azz-start-btn{background:linear-gradient(135deg,var(--primary,#5C8A72),var(--accent,#85A290));
    color:#fff;border:none;border-radius:10px;padding:.65rem;width:100%;
    font-weight:700;font-size:.9rem;cursor:pointer;transition:.2s;margin-top:.25rem}
.azz-start-btn:hover{opacity:.9}

#azzMsgArea{flex:1;overflow-y:auto;padding:.85rem .9rem;display:flex;flex-direction:column;
    gap:.5rem;background:#f7faf8}
.azz-bubble-wrap{display:flex;flex-direction:column;max-width:80%}
.azz-bubble-wrap.me{align-self:flex-end;align-items:flex-end}
.azz-bubble-wrap.them{align-self:flex-start}
.azz-bubble{padding:.5rem .85rem;border-radius:14px;font-size:.84rem;line-height:1.5;word-break:break-word}
.azz-bubble.me-bubble{background:var(--primary,#5C8A72);color:#fff;border-bottom-right-radius:3px}
.azz-bubble.user-bubble{background:#fff;border:1px solid #e0e0e0;border-bottom-left-radius:3px;color:#333}
.azz-time{font-size:.65rem;color:#aaa;margin-top:2px;padding:0 .2rem}

#azzInputBar{padding:.65rem .75rem;border-top:1px solid #eee;background:#fff;
    display:flex;gap:.5rem;align-items:flex-end;flex-shrink:0}
#azzTextInput{flex:1;border:1.5px solid #ddd;border-radius:10px;padding:.45rem .75rem;
    font-size:.84rem;resize:none;outline:none;max-height:90px;transition:.2s;
    font-family:inherit;line-height:1.4}
#azzTextInput:focus{border-color:var(--primary,#5C8A72)}
#azzSendBtn{background:var(--primary,#5C8A72);color:#fff;border:none;border-radius:10px;
    width:36px;height:36px;cursor:pointer;font-size:1rem;display:flex;
    align-items:center;justify-content:center;flex-shrink:0;transition:.2s}
#azzSendBtn:hover{opacity:.85}

.azz-typing{display:flex;gap:4px;align-items:center;padding:.4rem .6rem}
.azz-dot{width:7px;height:7px;border-radius:50%;background:#ccc;animation:azzBounce 1.2s infinite}
.azz-dot:nth-child(2){animation-delay:.2s}
.azz-dot:nth-child(3){animation-delay:.4s}
@keyframes azzBounce{0%,60%,100%{transform:translateY(0)}30%{transform:translateY(-6px)}}

.azz-welcome{text-align:center;padding:1rem 0 .5rem;color:#aaa;font-size:.78rem}
.azz-welcome i{display:block;font-size:2rem;margin-bottom:.4rem;opacity:.35}

@media(max-width:400px){
    #azzChatBox{width:calc(100vw - 16px);right:8px;bottom:82px;height:420px;border-radius:14px}
}
</style>

<!-- FAB Button -->
<button id="azzChatBtn" onclick="azzToggle()" title="Chat dengan kami">
    <i class="bi bi-chat-dots-fill" id="azzChatIcon"></i>
    <span id="azzChatUnread"></span>
</button>

<!-- Chat Box -->
<div id="azzChatBox">
    <div id="azzHeader">
        <div class="azz-avatar">🧕</div>
        <div>
            <div class="azz-title">Azzura Scarf</div>
            <div class="azz-subtitle" id="azzStatus">● Online · Siap membantu</div>
        </div>
        <button class="azz-close" onclick="azzToggle()" title="Tutup">✕</button>
    </div>
    <div id="azzBody"><!-- filled by JS --></div>
</div>`;
        document.body.appendChild(el);
    }

    // ── Info form (untuk guest yang belum punya nama) ─────────────────────
    function showInfoForm() {
        const isLogin = document.body.dataset.userId;
        if (isLogin) { startChat('',''); return; }

        document.getElementById('azzBody').innerHTML = `
        <div class="azz-info-box">
            <div>
                <h6>👋 Halo! Ada yang bisa kami bantu?</h6>
                <p style="margin-top:.3rem">Perkenalkan diri kamu sebelum mulai chat.</p>
            </div>
            <input type="text" id="azzGuestName"  placeholder="Nama kamu *" maxlength="80">
            <input type="email" id="azzGuestEmail" placeholder="Email (opsional)" maxlength="200">
            <button class="azz-start-btn" onclick="azzStartFromForm()">
                <i class="bi bi-chat-dots me-1"></i>Mulai Chat
            </button>
            <div style="font-size:.72rem;color:#aaa;text-align:center;margin-top:.25rem">
                Biasanya kami membalas dalam beberapa menit
            </div>
        </div>`;
    }

    window.azzStartFromForm = function() {
        const name  = (document.getElementById('azzGuestName')?.value || '').trim();
        const email = (document.getElementById('azzGuestEmail')?.value || '').trim();
        if (!name) { document.getElementById('azzGuestName').focus(); return; }
        startChat(name, email);
    };

    // ── Start chat (set info → init) ──────────────────────────────────────
    function startChat(name, email) {
        const fd = new FormData();
        fd.append('action', 'set_info');
        fd.append('name',   name);
        fd.append('email',  email);
        fetch(API, {method:'POST', body:fd})
            .then(() => initChat());
    }

    // ── Init chat ─────────────────────────────────────────────────────────
    function initChat() {
        fetch(API + '?action=init')
            .then(r => r.json())
            .then(d => {
                if (!d.ok) return;
                state.sessionId = d.session.id;
                state.started   = true;
                renderChatUI(d.messages);
                startPolling();
            });
    }

    // ── Render chat UI ────────────────────────────────────────────────────
    function renderChatUI(messages) {
        document.getElementById('azzBody').innerHTML = `
        <div id="azzMsgArea"></div>
        <div id="azzInputBar">
            <textarea id="azzTextInput" rows="1" placeholder="Ketik pesan..." onkeydown="azzEnter(event)" oninput="azzResize(this)"></textarea>
            <button id="azzSendBtn" onclick="azzSend()"><i class="bi bi-send-fill"></i></button>
        </div>`;

        const area = document.getElementById('azzMsgArea');
        if (messages.length === 0) {
            area.innerHTML = `<div class="azz-welcome">
                <i class="bi bi-chat-heart"></i>
                Hai! Kirim pesan untuk memulai percakapan.<br>Kami siap membantu 😊
            </div>`;
        } else {
            messages.forEach(m => renderMsg(m));
        }
        area.scrollTop = area.scrollHeight;
        if (messages.length > 0) state.lastId = Math.max(...messages.map(m => m.id));
        document.getElementById('azzTextInput').focus();
    }

    function renderMsg(m) {
        const area    = document.getElementById('azzMsgArea');
        if (!area) return;
        const isMe    = m.sender === 'user';
        const time    = new Date(m.created_at).toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'});
        const label   = isMe ? 'me' : 'them';
        const bubble  = isMe ? 'me-bubble' : 'user-bubble';

        // Remove welcome message if exists
        const welcome = area.querySelector('.azz-welcome');
        if (welcome) welcome.remove();

        const wrap = document.createElement('div');
        wrap.className = `azz-bubble-wrap ${label}`;
        if (!isMe) {
            wrap.innerHTML = `<div style="font-size:.68rem;color:#888;margin-bottom:2px;padding:0 .2rem">Admin Azzura</div>`;
        }
        wrap.innerHTML += `<div class="azz-bubble ${bubble}">${escHtml(m.message)}</div>
                           <div class="azz-time">${time}</div>`;
        area.appendChild(wrap);
        area.scrollTop = area.scrollHeight;
        if (m.id > state.lastId) state.lastId = m.id;
    }

    // ── Send message ──────────────────────────────────────────────────────
    window.azzSend = function() {
        const inp = document.getElementById('azzTextInput');
        if (!inp) return;
        const msg = inp.value.trim();
        if (!msg) return;

        const fd = new FormData();
        fd.append('action',  'send');
        fd.append('message', msg);
        inp.value = ''; inp.style.height = '';

        // Optimistic render
        renderMsg({sender:'user', message:msg, created_at:new Date().toISOString(), id:0});

        fetch(API, {method:'POST', body:fd})
            .then(r => r.json())
            .then(d => {
                if (d.ok && d.messages) {
                    // Sync last id
                    d.messages.forEach(m => { if (m.id > state.lastId) state.lastId = m.id; });
                }
            });
    };

    window.azzEnter = function(e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); azzSend(); }
    };

    window.azzResize = function(el) {
        el.style.height = '';
        el.style.height = Math.min(el.scrollHeight, 90) + 'px';
    };

    // ── Polling ───────────────────────────────────────────────────────────
    function startPolling() {
        clearInterval(state.pollTimer);
        state.pollTimer = setInterval(poll, POLL_MS);
    }

    function poll() {
        if (!state.sessionId) return;
        fetch(`${API}?action=poll&last_id=${state.lastId}`)
            .then(r => r.json())
            .then(d => {
                if (!d.ok || !d.messages.length) return;
                d.messages.forEach(m => {
                    renderMsg(m);
                    if (!state.open && m.sender === 'admin') {
                        state.unread++;
                        updateBadge();
                    }
                });
            });
    }

    // ── Toggle open/close ─────────────────────────────────────────────────
    window.azzToggle = function() {
        state.open = !state.open;
        const box  = document.getElementById('azzChatBox');
        const icon = document.getElementById('azzChatIcon');

        box.style.display = state.open ? 'flex' : 'none';
        icon.className    = state.open ? 'bi bi-x-lg' : 'bi bi-chat-dots-fill';

        if (state.open) {
            state.unread = 0;
            updateBadge();
            if (!state.inited) {
                state.inited = true;
                const isLogin = !!document.body.dataset.userId;
                if (isLogin) initChat(); else showInfoForm();
            } else if (state.started) {
                setTimeout(() => {
                    const a = document.getElementById('azzMsgArea');
                    if (a) a.scrollTop = a.scrollHeight;
                }, 100);
            }
        }
    };

    function updateBadge() {
        const badge = document.getElementById('azzChatUnread');
        if (state.unread > 0) {
            badge.textContent = state.unread > 9 ? '9+' : state.unread;
            badge.style.display = 'flex';
        } else {
            badge.style.display = 'none';
        }
    }

    function escHtml(t) {
        return String(t)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;').replace(/\n/g,'<br>');
    }

    // ── Bootstrap ─────────────────────────────────────────────────────────
    buildWidget();
})();
