<!-- Footer -->
<footer class="site-footer mt-5">
    <div class="footer-top">
        <div class="container">
            <div class="row g-4">
                <!-- Brand Column -->
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="brand-icon text-white">
                            <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
                                <circle cx="16" cy="16" r="15" stroke="currentColor" stroke-width="1.5"/>
                                <path d="M8 16 Q12 8 16 16 Q20 24 24 16" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div>
                            <span class="brand-name text-white fs-5">Azzura</span>
                            <span class="brand-sub d-block text-white opacity-75" style="letter-spacing:3px;font-size:10px">SCARF</span>
                        </div>
                    </div>
                    <p class="text-muted mb-4" style="font-size:0.9rem;line-height:1.8">
                        Azzura Scarf hadir untuk perempuan Muslim Indonesia yang menginginkan tampilan elegan, nyaman, dan berkelas. Setiap produk kami dibuat dengan cinta dan kualitas terbaik.
                    </p>
                    <!-- Social Media -->
                    <div class="d-flex gap-2">
                        <a href="#" class="social-btn"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="social-btn"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="social-btn"><i class="bi bi-tiktok"></i></a>
                        <a href="#" class="social-btn"><i class="bi bi-youtube"></i></a>
                        <a href="https://wa.me/6281234567890" class="social-btn"><i class="bi bi-whatsapp"></i></a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="col-6 col-lg-2">
                    <h6 class="footer-title">Navigasi</h6>
                    <ul class="footer-links">
                        <li><a href="<?= APP_URL ?>">Beranda</a></li>
                        <li><a href="<?= APP_URL ?>/products.php">Semua Produk</a></li>
                        <li><a href="<?= APP_URL ?>/products.php?filter=new">Terbaru</a></li>
                        <li><a href="<?= APP_URL ?>/products.php?filter=sale">Promo</a></li>
                        <li><a href="<?= APP_URL ?>/about.php">Tentang Kami</a></li>
                        <li><a href="<?= APP_URL ?>/contact.php">Kontak</a></li>
                    </ul>
                </div>

                <!-- Categories -->
                <div class="col-6 col-lg-2">
                    <h6 class="footer-title">Kategori</h6>
                    <ul class="footer-links">
                        <?php
                        $db = getDB();
                        $cats = $db->query("SELECT * FROM categories LIMIT 6")->fetchAll();
                        foreach ($cats as $cat):
                        ?>
                        <li><a href="<?= APP_URL ?>/products.php?category=<?= $cat['slug'] ?>"><?= sanitize($cat['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Customer Service -->
                <div class="col-lg-4">
                    <h6 class="footer-title">Layanan Pelanggan</h6>
                    <ul class="footer-links mb-4">
                        <li><a href="#">Cara Berbelanja</a></li>
                        <li><a href="#">Pengiriman & Ongkir</a></li>
                        <li><a href="#">Pengembalian Barang</a></li>
                        <li><a href="#">Syarat & Ketentuan</a></li>
                        <li><a href="#">Kebijakan Privasi</a></li>
                        <li><a href="<?= APP_URL ?>/faq.php">FAQ</a></li>
                    </ul>

                    <!-- Contact Info -->
                    <div class="contact-info">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-whatsapp text-success"></i>
                            <span>+62 812-3456-7890</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-envelope" style="color:var(--accent)"></i>
                            <span>hello@azzura-scarf.com</span>
                        </div>
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-geo-alt" style="color:var(--accent)"></i>
                            <span>Jl. Rancabali No. 15, Bandung, Jawa Barat</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Methods -->
    <div class="footer-payment">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="text-muted me-2" style="font-size:0.85rem">Metode Pembayaran:</span>
                    <div class="payment-badges d-flex gap-2 flex-wrap">
                        <span class="payment-badge">BCA</span>
                        <span class="payment-badge">Mandiri</span>
                        <span class="payment-badge">BNI</span>
                        <span class="payment-badge">GoPay</span>
                        <span class="payment-badge">OVO</span>
                        <span class="payment-badge">DANA</span>
                        <span class="payment-badge">COD</span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="text-muted me-2" style="font-size:0.85rem">Ekspedisi:</span>
                    <span class="payment-badge">JNE</span>
                    <span class="payment-badge">J&T</span>
                    <span class="payment-badge">SiCepat</span>
                    <span class="payment-badge">Anteraja</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center py-3 gap-2">
                <p class="text-muted mb-0" style="font-size:0.85rem">
                    &copy; <?= date('Y') ?> <strong>Azzura Scarf</strong>. All rights reserved.
                </p>
                <p class="text-muted mb-0" style="font-size:0.85rem">
                    Made with <span style="color:#e74c3c">♥</span> in Bandung, Indonesia
                </p>
            </div>
        </div>
    </div>
</footer>

<!-- Back to Top Button -->
<button class="back-to-top" id="backToTop" title="Kembali ke atas">
    <i class="bi bi-arrow-up"></i>
</button>

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:9999">
    <div id="cartToast" class="toast align-items-center text-white border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body" id="toastMessage">Produk ditambahkan ke keranjang!</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<!-- Dark Mode Toggle Button -->
<button id="dmToggleBtn"
    data-tooltip="Mode Gelap"
    title="Toggle Dark Mode"
    aria-label="Toggle Dark Mode Nexus"
    onclick="toggleNexus()">
    <span class="dm-icon-light"><i class="bi bi-moon-stars-fill"></i></span>
    <span class="dm-icon-dark"><i class="bi bi-sun-fill"></i></span>
</button>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<!-- Chat Widget -->
<?php if (!isAdmin()): ?>
<script>document.body.dataset.userId = '<?= $_SESSION['user_id'] ?? '' ?>';</script>
<script src="<?= APP_URL ?>/assets/js/chat-widget.js"></script>
<?php endif; ?>
<script src="<?= APP_URL ?>/assets/js/dark-nexus.js"></script>
</body>
</html>
