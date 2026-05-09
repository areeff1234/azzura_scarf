<?php
require_once 'includes/config.php';
$pageTitle = 'Beranda';
$db = getDB();

// Get Featured Products
$featured = $db->query("SELECT p.*, c.name as cat_name FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.is_featured = 1 AND p.status = 'active' 
    ORDER BY p.created_at DESC LIMIT 8")->fetchAll();

// Get New Products
$newProducts = $db->query("SELECT p.*, c.name as cat_name FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.is_new = 1 AND p.status = 'active' 
    ORDER BY p.created_at DESC LIMIT 4")->fetchAll();

// Get Categories
$categories = $db->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c 
    LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active'
    GROUP BY c.id ORDER BY c.name")->fetchAll();

// Get Testimonials (from reviews)
$reviews = $db->query("SELECT r.*, p.name as product_name FROM reviews r 
    LEFT JOIN products p ON r.product_id = p.id
    ORDER BY r.created_at DESC LIMIT 3")->fetchAll();

// Get active banners from DB (with fallback)
$dbBanners = [];
try {
    $dbBanners = $db->query("SELECT * FROM banners WHERE is_active=1 ORDER BY sort_order ASC, id ASC")->fetchAll();
} catch (Exception $e) { /* table not yet created, use static */ }

include 'includes/header.php';
?>

<!-- APP URL Meta Tag for JS -->
<meta name="app-url" content="<?= APP_URL ?>">

<!-- ============= HERO BANNER SLIDER ============= -->
<?php
$staticSlides = [
    ['bg'=>'linear-gradient(135deg,#1E2D26 0%,#5C8A72 55%,#85A290 100%)','badge'=>'✦ Koleksi Terbaru 2025','title'=>'Tampil <em>Anggun</em><br>Setiap Hari dengan<br><em>Azzura Scarf</em>','desc'=>'Koleksi hijab premium untuk perempuan Muslim Indonesia. Dibuat dari bahan terpilih, dirancang dengan sentuhan elegan dan modern.','btn'=>'Belanja Sekarang','link'=>APP_URL.'/products.php'],
    ['bg'=>'linear-gradient(135deg,#2D4A3E 0%,#4A7A65 45%,#85A290 100%)','badge'=>'🌿 Eco-Friendly Collection','title'=>'Pashmina <em>Lembut</em><br>Nyaman Sepanjang<br><em>Hari</em>','desc'=>'Koleksi pashmina berbahan viscose premium — ringan, adem, dan tahan lama. Cocok untuk aktivitas sehari-hari maupun acara spesial.','btn'=>'Lihat Pashmina','link'=>APP_URL.'/products.php'],
    ['bg'=>'linear-gradient(135deg,#1E2D26 0%,#5C8A72 50%,#C4926A 100%)','badge'=>'🎁 Spesial Gift Box','title'=>'Hadiah <em>Terbaik</em><br>untuk Orang-orang<br><em>Tersayang</em>','desc'=>'Pilihan hampers hijab eksklusif dalam kemasan cantik. Tersedia paket gift box premium untuk hadiah spesial.','btn'=>'Lihat Gift Box','link'=>APP_URL.'/products.php'],
];
$slides      = !empty($dbBanners) ? null : $staticSlides;
$useDB       = !empty($dbBanners);
$slideCount  = $useDB ? count($dbBanners) : count($staticSlides);
$bannerUrl   = APP_URL . '/uploads/banners/';
?>
<section class="hero-slider-section position-relative overflow-hidden" style="min-height:90vh;">
<div class="hero-slides">

<?php if ($useDB): foreach ($dbBanners as $i => $b): ?>
<div class="hero-slide <?= $i===0?'active':'' ?>" style="background:<?= htmlspecialchars($b['bg_color']) ?>">
    <?php if ($b['image']): ?><div style="position:absolute;inset:0;background:url('<?= $bannerUrl.$b['image'] ?>') center/cover;opacity:.35;z-index:0"></div><?php endif; ?>
    <div class="hero-slide-overlay"></div>
    <div class="container position-relative" style="z-index:2;padding-top:5rem;padding-bottom:5rem;min-height:90vh;display:flex;align-items:center">
        <div class="w-100">
            <?php if ($b['badge_text']): ?><div class="hero-badge"><?= htmlspecialchars($b['badge_text']) ?></div><?php endif; ?>
            <h1 class="hero-title" style="max-width:700px"><?= nl2br(htmlspecialchars($b['title'])) ?></h1>
            <?php if ($b['subtitle']): ?><p class="hero-desc"><?= htmlspecialchars($b['subtitle']) ?></p><?php endif; ?>
            <div class="d-flex gap-3 flex-wrap mt-4">
                <a href="<?= htmlspecialchars($b['button_link'] ?: APP_URL.'/products.php') ?>" class="btn btn-hero-primary"><?= htmlspecialchars($b['button_text']??'Belanja Sekarang') ?> <i class="bi bi-arrow-right ms-2"></i></a>
                <a href="<?= APP_URL ?>/products.php?filter=new" class="btn btn-hero-outline">Koleksi Baru</a>
            </div>
        </div>
    </div>
</div>
<?php endforeach; else: foreach ($staticSlides as $i => $sl): ?>
<div class="hero-slide <?= $i===0?'active':'' ?>" style="background:<?= $sl['bg'] ?>">
    <div class="hero-slide-overlay"></div>
    <div class="container position-relative h-100" style="z-index:2">
        <div class="row align-items-center h-100 g-5" style="min-height:90vh;">
            <div class="col-lg-7 fade-in-up">
                <div class="hero-badge"><?= $sl['badge'] ?></div>
                <h1 class="hero-title"><?= $sl['title'] ?></h1>
                <p class="hero-desc"><?= $sl['desc'] ?></p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="<?= $sl['link'] ?>" class="btn btn-hero-primary"><?= $sl['btn'] ?> <i class="bi bi-arrow-right ms-2"></i></a>
                    <a href="<?= APP_URL ?>/products.php?filter=new" class="btn btn-hero-outline">Koleksi Baru</a>
                </div>
                <div class="hero-stats mt-4 pt-4" style="border-top:1px solid rgba(255,255,255,0.15)">
                    <div class="row g-4">
                        <div class="col-4"><div class="hero-stat-number">500+</div><div class="hero-stat-label">Produk</div></div>
                        <div class="col-4"><div class="hero-stat-number">10K+</div><div class="hero-stat-label">Pelanggan</div></div>
                        <div class="col-4"><div class="hero-stat-number">4.9★</div><div class="hero-stat-label">Rating</div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; endif; ?>

</div><!-- end .hero-slides -->

<button class="hero-slider-btn hero-prev" onclick="heroSlider(-1)" aria-label="Previous"><i class="bi bi-chevron-left"></i></button>
<button class="hero-slider-btn hero-next" onclick="heroSlider(1)" aria-label="Next"><i class="bi bi-chevron-right"></i></button>

<div class="hero-dots">
<?php for ($d=0; $d<$slideCount; $d++): ?>
<span class="hero-dot <?= $d===0?'active':'' ?>" onclick="heroGoTo(<?= $d ?>)"></span>
<?php endfor; ?>
</div>

<div class="hero-progress"><div class="hero-progress-bar" id="heroProgressBar"></div></div>
</section>

<style>
.hero-slider-section { position: relative; }
.hero-slides { position: relative; width: 100%; }
.hero-slide { display: none; position: relative; min-height: 90vh; width: 100%; }
.hero-slide.active { display: block; animation: slideIn 0.7s ease; }
@keyframes slideIn { from { opacity: 0; transform: scale(1.02); } to { opacity: 1; transform: scale(1); } }
.hero-slide-overlay { position: absolute; inset: 0; background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23E5DAC8' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); pointer-events: none; z-index:1; }
.hero-slider-btn { position: absolute; top: 50%; transform: translateY(-50%); z-index: 10; background: rgba(255,255,255,0.15); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.25); color: #fff; width: 52px; height: 52px; border-radius: 50%; font-size: 1.2rem; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; }
.hero-slider-btn:hover { background: rgba(255,255,255,0.3); transform: translateY(-50%) scale(1.05); }
.hero-prev { left: 1.5rem; } .hero-next { right: 1.5rem; }
.hero-dots { position: absolute; bottom: 2rem; left: 50%; transform: translateX(-50%); z-index: 10; display: flex; gap: 0.5rem; }
.hero-dot { width: 10px; height: 10px; border-radius: 50%; background: rgba(255,255,255,0.4); cursor: pointer; transition: all 0.3s ease; border: none; display:inline-block; }
.hero-dot.active { background: #EAD5B7; width: 28px; border-radius: 5px; }
.hero-progress { position: absolute; bottom: 0; left: 0; width: 100%; height: 3px; background: rgba(255,255,255,0.1); z-index: 10; }
.hero-progress-bar { height: 100%; background: #C4926A; width: 0%; transition: width linear; }
@media (max-width: 768px) { .hero-slide { min-height: 75vh; } .hero-slider-btn { width: 40px; height: 40px; font-size: 1rem; } .hero-prev { left: 0.75rem; } .hero-next { right: 0.75rem; } }
</style>

<script>
(function() {
    const slides = document.querySelectorAll('.hero-slide');
    const dots   = document.querySelectorAll('.hero-dot');
    const bar    = document.getElementById('heroProgressBar');
    const DURATION = 5000;
    let current = 0;
    let timer;

    // FIX: Guard against 0 slides (table empty) to avoid JS crash
    if (!slides.length) return;

    function show(idx) {
        // FIX: Only remove/add active if index actually changes (prevents flicker on single slide)
        const next = (idx + slides.length) % slides.length;
        if (next === current && slides[current].classList.contains('active')) {
            // Same slide — just restart progress bar
            bar.style.transition='none'; bar.style.width='0%';
            requestAnimationFrame(()=>requestAnimationFrame(()=>{ bar.style.transition='width '+DURATION+'ms linear'; bar.style.width='100%'; }));
            return;
        }
        slides[current].classList.remove('active');
        if (dots[current]) dots[current].classList.remove('active');
        current = next;
        slides[current].classList.add('active');
        if (dots[current]) dots[current].classList.add('active');
        bar.style.transition='none'; bar.style.width='0%';
        requestAnimationFrame(()=>requestAnimationFrame(()=>{ bar.style.transition='width '+DURATION+'ms linear'; bar.style.width='100%'; }));
    }

    // FIX: autoPlay only fires if there are multiple slides
    function autoPlay() {
        clearTimeout(timer);
        if (slides.length > 1) {
            timer = setTimeout(()=>{ show(current+1); autoPlay(); }, DURATION);
        }
    }

    window.heroSlider = function(d){ clearTimeout(timer); show(current+d); autoPlay(); };
    window.heroGoTo   = function(i){ clearTimeout(timer); show(i); autoPlay(); };

    // FIX: Init first slide directly (no show() call) then start progress + autoplay
    slides[0].classList.add('active');
    if (dots[0]) dots[0].classList.add('active');
    bar.style.transition='none'; bar.style.width='0%';
    requestAnimationFrame(()=>requestAnimationFrame(()=>{ bar.style.transition='width '+DURATION+'ms linear'; bar.style.width='100%'; }));
    autoPlay();
})();
</script>

<!-- ============= FEATURES ============= -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="row g-4">
            <?php
            $features = [
                ['bi-truck', 'Gratis Ongkir', 'Min. pembelian ' . formatPrice(FREE_SHIPPING_MIN)],
                ['bi-shield-check', 'Produk Asli', '100% original bergaransi'],
                ['bi-arrow-return-left', 'Easy Return', 'Pengembalian dalam 7 hari'],
                ['bi-headset', 'CS Responsif', 'Siap bantu 08.00 - 21.00'],
            ];
            foreach ($features as $f):
            ?>
            <div class="col-6 col-lg-3">
                <div class="feature-card">
                    <div class="feature-icon-wrap">
                        <i class="bi <?= $f[0] ?>"></i>
                    </div>
                    <h6><?= $f[1] ?></h6>
                    <p><?= $f[2] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============= CATEGORIES ============= -->
<?php if (!empty($categories)): ?>
<section class="py-5 py-lg-6">
    <div class="container">
        <div class="section-header text-center">
            <div class="section-eyebrow">Temukan</div>
            <h2 class="section-title">Koleksi Kami</h2>
            <div class="section-divider mx-auto"></div>
        </div>

        <div class="row g-3">
            <?php foreach ($categories as $i => $cat): 
                $cols = ($i === 0) ? 'col-md-6 col-lg-4' : 'col-6 col-md-3 col-lg-2';
            ?>
            <div class="<?= $cols ?>">
                <a href="<?= APP_URL ?>/products.php?category=<?= $cat['slug'] ?>" class="d-block">
                    <div class="category-card">
                        <?php 
                        $catImgPath = UPLOAD_DIR . 'products/' . ($cat['image'] ?? '');
                        if ($cat['image'] && file_exists($catImgPath)):
                        ?>
                        <img src="<?= getProductImage($cat['image']) ?>" class="category-card-img" alt="<?= sanitize($cat['name']) ?>">
                        <?php else: ?>
                        <!-- Placeholder Category Image -->
                        <div style="width:100%;height:100%;background:linear-gradient(135deg, var(--blush), var(--accent-light));display:flex;align-items:center;justify-content:center;">
                            <i class="bi bi-bag-heart" style="font-size:3rem;color:var(--secondary);opacity:0.4"></i>
                        </div>
                        <?php endif; ?>
                        <div class="category-overlay"></div>
                        <div class="category-info">
                            <h5><?= sanitize($cat['name']) ?></h5>
                            <small><?= $cat['product_count'] ?> produk</small>
                        </div>
                        <div class="category-arrow"><i class="bi bi-arrow-right"></i></div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============= FEATURED PRODUCTS ============= -->
<?php if (!empty($featured)): ?>
<section class="py-5 py-lg-6 bg-white">
    <div class="container">
        <div class="section-header d-flex justify-content-between align-items-end">
            <div>
                <div class="section-eyebrow">Pilihan Terbaik</div>
                <h2 class="section-title mb-0">Produk Unggulan</h2>
                <div class="section-divider"></div>
            </div>
            <a href="<?= APP_URL ?>/products.php?filter=featured" class="btn btn-outline-secondary btn-sm d-none d-md-block">
                Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-3 g-md-4">
            <?php foreach ($featured as $product): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <?php include 'includes/product-card.php'; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-4 d-md-none">
            <a href="<?= APP_URL ?>/products.php?filter=featured" class="btn btn-outline-secondary">Lihat Semua</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============= PROMO BANNER ============= -->
<section class="py-5">
    <div class="container">
        <div class="promo-banner">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <div class="hero-badge mb-3">✦ Penawaran Spesial</div>
                    <h2 class="hero-title" style="font-size:clamp(1.8rem,4vw,3rem)">
                        Diskon hingga <em>30%</em><br>untuk Koleksi Terpilih
                    </h2>
                    <p class="hero-desc mb-4">Gunakan kode <strong style="color:var(--accent-light)">AZZURA10</strong> untuk diskon 10% di pembelian pertamamu!</p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="<?= APP_URL ?>/products.php?filter=sale" class="btn btn-hero-primary">
                            Belanja Promo <i class="bi bi-tag ms-2"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-5 text-center d-none d-lg-block">
                    <div style="font-family:'Cormorant Garamond',serif;color:rgba(201,169,110,0.15);font-size:10rem;font-weight:700;line-height:1;">30%</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============= NEW ARRIVALS ============= -->
<?php if (!empty($newProducts)): ?>
<section class="py-5 py-lg-6">
    <div class="container">
        <div class="section-header text-center">
            <div class="section-eyebrow">Just In</div>
            <h2 class="section-title">Terbaru</h2>
            <div class="section-divider mx-auto"></div>
            <p class="section-desc mx-auto">Koleksi hijab terbaru yang telah hadir untuk melengkapi penampilan Anda</p>
        </div>

        <div class="row g-4">
            <?php foreach ($newProducts as $product): ?>
            <div class="col-6 col-lg-3">
                <?php include 'includes/product-card.php'; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============= WHY CHOOSE US ============= -->
<section class="py-5 py-lg-6 bg-white">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <div class="section-eyebrow">Mengapa Kami</div>
                <h2 class="section-title">Lebih dari Sekedar Hijab</h2>
                <div class="section-divider"></div>
                <p class="text-muted mb-4">Kami percaya bahwa setiap perempuan berhak tampil cantik, percaya diri, dan nyaman. Azzura Scarf hadir sebagai sahabat terpercaya untuk gaya hijab Anda.</p>
                
                <div class="d-flex flex-column gap-3">
                    <?php
                    $points = [
                        ['bi-gem', 'Bahan Premium', 'Setiap produk menggunakan bahan pilihan yang lembut dan nyaman di kulit.'],
                        ['bi-palette', 'Desain Eksklusif', 'Motif dan warna dikurasi khusus mengikuti tren fashion terkini.'],
                        ['bi-heart', 'Dibuat dengan Cinta', 'Setiap helai hijab kami kerjakan dengan penuh dedikasi dan perhatian.'],
                    ];
                    foreach ($points as $p):
                    ?>
                    <div class="d-flex gap-3">
                        <div style="width:44px;height:44px;background:var(--blush);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi <?= $p[0] ?>" style="color:var(--secondary);font-size:1.1rem"></i>
                        </div>
                        <div>
                            <div class="fw-semibold mb-1" style="color:var(--primary)"><?= $p[1] ?></div>
                            <div style="font-size:0.88rem;color:var(--text-muted)"><?= $p[2] ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-6">
                        <div style="background:var(--blush);border-radius:20px;height:240px;display:flex;align-items:center;justify-content:center;">
                            <i class="bi bi-bag-heart" style="font-size:5rem;color:var(--secondary);opacity:0.4"></i>
                        </div>
                    </div>
                    <div class="col-6 mt-4">
                        <div style="background:linear-gradient(135deg,var(--primary),var(--secondary));border-radius:20px;height:240px;display:flex;align-items:center;justify-content:center;">
                            <div class="text-center">
                                <div style="font-family:'Cormorant Garamond',serif;font-size:3rem;color:var(--accent-light);font-weight:700">500+</div>
                                <div style="color:rgba(255,255,255,0.7);font-size:0.85rem;letter-spacing:1px">PRODUK PILIHAN</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div style="background:var(--accent-light);border-radius:16px;padding:1.5rem;display:flex;justify-content:space-around;align-items:center;gap:1rem">
                            <?php
                            $stats = [['10K+','Pelanggan Puas'], ['4.9','Rating Bintang'], ['5','Tahun Berpengalaman']];
                            foreach ($stats as $s):
                            ?>
                            <div class="text-center">
                                <div style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;font-weight:700;color:var(--primary)"><?= $s[0] ?></div>
                                <div style="font-size:0.78rem;color:var(--secondary);letter-spacing:0.5px"><?= $s[1] ?></div>
                            </div>
                            <?php if ($s !== end($stats)): ?>
                            <div style="width:1px;height:40px;background:var(--border)"></div>
                            <?php endif; endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============= TESTIMONIALS ============= -->
<section class="py-5 py-lg-6">
    <div class="container">
        <div class="section-header text-center">
            <div class="section-eyebrow">Kata Mereka</div>
            <h2 class="section-title">Ulasan Pelanggan</h2>
            <div class="section-divider mx-auto"></div>
        </div>

        <div class="row g-4">
            <?php if (!empty($reviews)): ?>
                <?php foreach ($reviews as $review): ?>
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <div class="testimonial-stars">★★★★★</div>
                        <p class="testimonial-text">"<?= sanitize($review['comment'] ?? 'Produknya bagus banget, bahan lembut dan warnanya cantik. Sangat puas dengan pembelian ini!') ?>"</p>
                        <div class="testimonial-author">
                            <div class="author-avatar"><?= strtoupper(substr($review['name'] ?? 'A', 0, 1)) ?></div>
                            <div>
                                <div class="author-name"><?= sanitize($review['name'] ?? 'Pelanggan Azzura') ?></div>
                                <div class="author-loc"><?= sanitize($review['product_name'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Default testimonials -->
                <?php
                $defaultReviews = [
                    ['name'=>'Fatimah S.','loc'=>'Jakarta','text'=>'Hijab voalnya super lembut! Warnanya persis seperti foto, pengirimannya juga cepat. Pasti repeat order!'],
                    ['name'=>'Nurhaliza A.','loc'=>'Surabaya','text'=>'Pashmina wolfisnya tebal tapi nggak gerah. Udah beli 3 warna dan semua bagus. Recommended banget!'],
                    ['name'=>'Dewi R.','loc'=>'Bandung','text'=>'Bergo instannya praktis banget buat hari-hari. Bahannya adem dan nggak bikin pusing. Love it!'],
                ];
                foreach ($defaultReviews as $r):
                ?>
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <div class="testimonial-stars">★★★★★</div>
                        <p class="testimonial-text">"<?= $r['text'] ?>"</p>
                        <div class="testimonial-author">
                            <div class="author-avatar"><?= $r['name'][0] ?></div>
                            <div>
                                <div class="author-name"><?= $r['name'] ?></div>
                                <div class="author-loc"><?= $r['loc'] ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============= NEWSLETTER ============= -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 text-center">
                <div class="section-eyebrow">Newsletter</div>
                <h3 class="section-title">Dapatkan Update Terbaru</h3>
                <p class="text-muted mb-4">Daftar sekarang dan dapatkan diskon 10% untuk pembelian pertamamu!</p>
                <form class="d-flex gap-2">
                    <input type="email" class="form-control" placeholder="Masukkan email Anda..." required>
                    <button type="submit" class="btn btn-hero-primary" style="white-space:nowrap">Daftar</button>
                </form>
                <small class="text-muted mt-2 d-block">Kami tidak akan mengirim spam. Unsubscribe kapan saja.</small>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
