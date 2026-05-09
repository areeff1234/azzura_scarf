</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const APP_URL = document.querySelector('meta[name="app-url"]')?.content || '';

// Sidebar toggle
const toggle = document.getElementById('sidebarToggle');
const sidebar = document.getElementById('adminSidebar');
if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', e => {
        if (!sidebar.contains(e.target) && !toggle.contains(e.target)) sidebar.classList.remove('open');
    });
}

// Confirm delete
function confirmDelete(msg) { return confirm(msg || 'Yakin ingin menghapus data ini?'); }

// ── Chat unread badge poller ──────────────────────────────────────────────
(function(){
    function checkChat(){
        fetch(APP_URL+'/admin/chat-api.php?action=unread_count')
            .then(r=>r.json())
            .then(d=>{
                var b=document.getElementById('adminChatBadge');
                if(!b) return;
                if(d.ok && d.count>0){ b.textContent=d.count>9?'9+':d.count; b.style.display='flex'; }
                else { b.style.display='none'; }
            }).catch(function(){});
    }
    checkChat();
    setInterval(checkChat, 5000);
})();
</script>
</body>
</html>
