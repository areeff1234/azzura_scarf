// ============================================
// Azzura Scarf - Main JavaScript
// ============================================

document.addEventListener('DOMContentLoaded', function () {

    // ---- Navbar Scroll Effect ----
    const navbar = document.querySelector('.main-navbar');
    if (navbar) {
        window.addEventListener('scroll', () => {
            navbar.classList.toggle('scrolled', window.scrollY > 50);
        });
    }

    // ---- Back to Top Button ----
    const backBtn = document.getElementById('backToTop');
    if (backBtn) {
        window.addEventListener('scroll', () => {
            backBtn.classList.toggle('visible', window.scrollY > 400);
        });
        backBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    // ---- Add to Cart (AJAX) ----
    document.querySelectorAll('.btn-add-cart, .btn-cart-large').forEach(btn => {
        btn.addEventListener('click', async function (e) {
            e.preventDefault();

            // Cek login dulu via data attribute (di-inject dari PHP)
            if (this.dataset.requireLogin === '1') {
                var modal = new bootstrap.Modal(document.getElementById('loginGateModal'));
                modal.show();
                return;
            }

            const productId = this.dataset.productId;
            const qty = document.getElementById('quantity')?.value || 1;
            const original = this.innerHTML;
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menambahkan...';
            this.disabled = true;

            try {
                const res = await fetch(APP_URL + '/cart-action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=add&product_id=${productId}&quantity=${qty}`
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message || 'Produk ditambahkan ke keranjang!', 'success');
                    updateCartCount(data.cart_count);
                } else if (data.message === 'login_required') {
                    // Server juga block → tampilkan modal
                    var modal = new bootstrap.Modal(document.getElementById('loginGateModal'));
                    modal.show();
                } else {
                    showToast(data.message || 'Gagal menambahkan produk.', 'danger');
                }
            } catch (err) {
                showToast('Terjadi kesalahan. Silakan coba lagi.', 'danger');
            } finally {
                this.innerHTML = original;
                this.disabled = false;
            }
        });
    });

    // ---- Wishlist Toggle ----
    document.querySelectorAll('.btn-wishlist, .btn-wishlist-large').forEach(btn => {
        btn.addEventListener('click', async function (e) {
            e.preventDefault();
            const productId = this.dataset.productId;
            try {
                const res = await fetch(APP_URL + '/wishlist-action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `product_id=${productId}`
                });
                const data = await res.json();
                if (data.success) {
                    this.classList.toggle('wishlisted', data.added);
                    const icon = this.querySelector('i');
                    if (icon) icon.className = data.added ? 'bi bi-heart-fill' : 'bi bi-heart';
                    showToast(data.message, data.added ? 'success' : 'info');
                } else {
                    window.location.href = APP_URL + '/login.php';
                }
            } catch (err) {
                console.error(err);
            }
        });
    });

    // ---- Quantity Controls ----
    window.changeQty = function (delta) {
        const input = document.getElementById('quantity');
        if (input) {
            const newVal = Math.max(1, parseInt(input.value || 1) + delta);
            const max = parseInt(input.max) || 99;
            input.value = Math.min(newVal, max);
        }
    };

    // ---- Cart Quantity Update ----
    document.querySelectorAll('.cart-qty-btn').forEach(btn => {
        btn.addEventListener('click', async function () {
            const cartId = this.dataset.cartId;
            const action = this.dataset.action;
            try {
                const res = await fetch(APP_URL + '/cart-action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=${action}&cart_id=${cartId}`
                });
                const data = await res.json();
                if (data.success) location.reload();
            } catch (err) { console.error(err); }
        });
    });

    // ---- Remove from Cart ----
    document.querySelectorAll('.btn-remove-cart').forEach(btn => {
        btn.addEventListener('click', async function () {
            if (!confirm('Hapus produk ini dari keranjang?')) return;
            const cartId = this.dataset.cartId;
            try {
                const res = await fetch(APP_URL + '/cart-action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=remove&cart_id=${cartId}`
                });
                const data = await res.json();
                if (data.success) location.reload();
            } catch (err) { console.error(err); }
        });
    });

    // ---- Coupon Code ----
    const couponBtn = document.getElementById('applyCoupon');
    if (couponBtn) {
        couponBtn.addEventListener('click', async function () {
            const code = document.getElementById('couponCode')?.value.trim();
            if (!code) return showToast('Masukkan kode kupon!', 'warning');

            const res = await fetch(APP_URL + '/cart-action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=coupon&code=${encodeURIComponent(code)}`
            });
            const data = await res.json();
            showToast(data.message, data.success ? 'success' : 'danger');
            if (data.success) location.reload();
        });
    }

    // ---- Product Image Gallery ----
    document.querySelectorAll('.thumb-img').forEach(thumb => {
        thumb.addEventListener('click', function () {
            document.querySelectorAll('.thumb-img').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            const mainImg = document.querySelector('.main-product-img');
            if (mainImg) mainImg.src = this.querySelector('img').src;
        });
    });

    // ---- Filter Form Auto Submit ----
    const filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.querySelectorAll('input[type="checkbox"], select').forEach(el => {
            el.addEventListener('change', () => filterForm.submit());
        });
    }

    // ---- Admin Sidebar Toggle (Mobile) ----
    const sidebarToggle = document.getElementById('sidebarToggle');
    const adminSidebar = document.querySelector('.admin-sidebar');
    if (sidebarToggle && adminSidebar) {
        sidebarToggle.addEventListener('click', () => {
            adminSidebar.classList.toggle('open');
        });
    }

    // ---- Toast Notification ----
    window.showToast = function (message, type = 'success') {
        const toast = document.getElementById('cartToast');
        const toastMsg = document.getElementById('toastMessage');
        if (!toast || !toastMsg) return;

        const colors = {
            success: '#2c1810',
            danger: '#842029',
            warning: '#856404',
            info: '#0a58ca'
        };

        toast.style.background = colors[type] || colors.success;
        toastMsg.textContent = message;

        const bsToast = bootstrap.Toast.getOrCreateInstance(toast, { delay: 3000 });
        bsToast.show();
    };

    // ---- Cart Count Update ----
    window.updateCartCount = function (count) {
        let badge = document.querySelector('.cart-badge');
        const cartIcon = document.querySelector('a[href*="cart.php"] .nav-icon-btn, a[href*="cart.php"]');
        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'cart-badge';
                cartIcon?.appendChild(badge);
            }
            badge.textContent = count;
        } else if (badge) {
            badge.remove();
        }
    };

    // ---- Animate on Scroll ----
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animationPlayState = 'running';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.product-card, .feature-card, .testimonial-card').forEach(el => {
        el.style.animationPlayState = 'paused';
        observer.observe(el);
    });

    // ---- Image preview for admin upload ----
    const imgInput = document.getElementById('productImage');
    const imgPreview = document.getElementById('imagePreview');
    if (imgInput && imgPreview) {
        imgInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                imgPreview.src = URL.createObjectURL(this.files[0]);
                imgPreview.style.display = 'block';
            }
        });
    }
});

// Global APP_URL (set in HTML)
const APP_URL = document.querySelector('meta[name="app-url"]')?.content || '';
