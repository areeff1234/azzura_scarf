/* ═══════════════════════════════════════════════════════════════
   AZZURA SCARF — Dark Mode "Nexus" JS
   Handles: toggle, persistence, transition, preloader theming
   ═══════════════════════════════════════════════════════════════ */

(function () {
    'use strict';

    const STORAGE_KEY = 'azzura_theme';
    const NEXUS = 'nexus';
    const root  = document.documentElement;

    /* ── Apply saved theme immediately (anti-FOUC guard already in <head>) ── */
    function applyTheme(theme) {
        if (theme === NEXUS) {
            root.setAttribute('data-theme', NEXUS);
        } else {
            root.removeAttribute('data-theme');
        }
        updateToggleBtn(theme);
        updatePreloader(theme);
        updateMetaTheme(theme);
    }

    /* ── Toggle ─────────────────────────────────────────────────── */
    window.toggleNexus = function () {
        const current = localStorage.getItem(STORAGE_KEY);
        const next    = current === NEXUS ? 'light' : NEXUS;

        /* Smooth full-page transition */
        root.style.transition = 'background-color 0.35s ease, color 0.35s ease';

        applyTheme(next);
        localStorage.setItem(STORAGE_KEY, next);

        /* Ripple flash effect on toggle */
        spawnRipple(next);

        setTimeout(() => { root.style.transition = ''; }, 400);
    };

    /* ── Update toggle button appearance ─────────────────────────── */
    function updateToggleBtn(theme) {
        const btn = document.getElementById('dmToggleBtn');
        if (!btn) return;
        const isNexus = theme === NEXUS;
        btn.setAttribute('data-tooltip', isNexus ? 'Mode Terang' : 'Mode Gelap Nexus');
        btn.setAttribute('aria-pressed', String(isNexus));
    }

    /* ── Update preloader colour ──────────────────────────────────── */
    function updatePreloader(theme) {
        const pl = document.getElementById('preloader');
        if (!pl) return;
        if (theme === NEXUS) {
            pl.style.background = '#07090f';
        } else {
            pl.style.background = '';
        }
    }

    /* ── Meta theme-color for mobile browsers ────────────────────── */
    function updateMetaTheme(theme) {
        let meta = document.querySelector('meta[name="theme-color"]');
        if (!meta) {
            meta = document.createElement('meta');
            meta.name = 'theme-color';
            document.head.appendChild(meta);
        }
        meta.content = theme === NEXUS ? '#07090f' : '#fdf5f7';
    }

    /* ── Ripple flash on toggle ──────────────────────────────────── */
    function spawnRipple(theme) {
        const btn = document.getElementById('dmToggleBtn');
        if (!btn) return;
        const rect = btn.getBoundingClientRect();
        const ripple = document.createElement('div');
        const color = theme === NEXUS ? 'rgba(255,107,157,0.15)' : 'rgba(253,245,247,0.6)';
        Object.assign(ripple.style, {
            position: 'fixed',
            borderRadius: '50%',
            background: color,
            width: '10px', height: '10px',
            left: (rect.left + rect.width / 2) + 'px',
            top:  (rect.top  + rect.height / 2) + 'px',
            transform: 'translate(-50%,-50%) scale(0)',
            transition: 'transform 0.7s ease, opacity 0.7s ease',
            pointerEvents: 'none',
            zIndex: '9990',
            opacity: '1',
        });
        document.body.appendChild(ripple);
        requestAnimationFrame(() => {
            ripple.style.transform = 'translate(-50%,-50%) scale(300)';
            ripple.style.opacity = '0';
        });
        setTimeout(() => ripple.remove(), 750);
    }

    /* ── Keyboard shortcut: Alt + D ──────────────────────────────── */
    document.addEventListener('keydown', function (e) {
        if (e.altKey && (e.key === 'd' || e.key === 'D')) {
            e.preventDefault();
            toggleNexus();
        }
    });

    /* ── System dark mode preference listener ────────────────────── */
    if (window.matchMedia) {
        const mq = window.matchMedia('(prefers-color-scheme: dark)');
        /* Only respect system preference if user hasn't manually chosen */
        if (!localStorage.getItem(STORAGE_KEY)) {
            if (mq.matches) {
                applyTheme(NEXUS);
                localStorage.setItem(STORAGE_KEY, NEXUS);
            }
        }
        mq.addEventListener('change', function (e) {
            /* Only auto-switch if user hasn't pinned a choice in this session */
            if (!sessionStorage.getItem('azzura_theme_pinned')) {
                const next = e.matches ? NEXUS : 'light';
                applyTheme(next);
                localStorage.setItem(STORAGE_KEY, next);
            }
        });
    }

    /* ── Pin preference when user manually toggles ──────────────── */
    const _origToggle = window.toggleNexus;
    window.toggleNexus = function () {
        sessionStorage.setItem('azzura_theme_pinned', '1');
        _origToggle();
    };

    /* ── Init on DOM ready ───────────────────────────────────────── */
    function init() {
        const saved = localStorage.getItem(STORAGE_KEY);
        applyTheme(saved || 'light');

        /* Animate toggle btn in */
        const btn = document.getElementById('dmToggleBtn');
        if (btn) {
            btn.style.opacity = '0';
            btn.style.transform = 'scale(0.5)';
            setTimeout(() => {
                btn.style.transition = 'all 0.5s cubic-bezier(0.34,1.56,0.64,1)';
                btn.style.opacity = '1';
                btn.style.transform = 'scale(1)';
            }, 600);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
