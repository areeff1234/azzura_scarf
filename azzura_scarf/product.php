<?php
require_once 'includes/config.php';
$db = getDB();

$slug = sanitize($_GET['slug'] ?? '');
if (!$slug) redirect('/products.php');

$stmt = $db->prepare("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.slug = ? AND p.status = 'active'");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    flashMessage('danger', 'Produk tidak ditemukan.');
    redirect('/products.php');
}

// Get related products
$related = $db->prepare("SELECT p.*, c.name as cat_name FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' LIMIT 4");
$related->execute([$product['category_id'], $product['id']]);
$relatedProducts = $related->fetchAll();

// Get reviews
$reviews = $db->prepare("SELECT * FROM reviews WHERE product_id = ? ORDER BY created_at DESC LIMIT 5");
$reviews->execute([$product['id']]);
$productReviews = $reviews->fetchAll();

$avgRating = 5;
if (!empty($productReviews)) {
    $avgRating = array_sum(array_column($productReviews, 'rating')) / count($productReviews);
}

// Check wishlist
$inWishlist = false;
if (isLoggedIn()) {
    $wStmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $wStmt->execute([$_SESSION['user_id'], $product['id']]);
    $inWishlist = (bool)$wStmt->fetch();
}

$pageTitle = $product['name'];
include 'includes/header.php';
?>

<meta name="app-url" content="<?= APP_URL ?>">

<!-- Breadcrumb -->
<div class="bg-white border-bottom py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/products.php">Produk</a></li>
                <?php if ($product['cat_name']): ?>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/products.php?category=<?= $product['cat_slug'] ?>"><?= sanitize($product['cat_name']) ?></a></li>
                <?php endif; ?>
                <li class="breadcrumb-item active"><?= sanitize($product['name']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">

        <!-- ===== PRODUCT IMAGES ===== -->
        <div class="col-lg-5">
            <div class="product-detail-images">
                <div class="main-image">
                    <img src="<?= getProductImage($product['image']) ?>" 
                         alt="<?= sanitize($product['name']) ?>" 
                         class="main-product-img"
                         style="width:100%;height:100%;object-fit:cover">
                </div>
                <!-- Thumbnails (same image as demo) -->
                <div class="thumb-images">
                    <?php for ($i = 0; $i < 4; $i++): ?>
                    <div class="thumb-img <?= $i === 0 ? 'active' : '' ?>">
                        <img src="<?= getProductImage($product['image']) ?>" alt="">
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <!-- ===== PRODUCT INFO ===== -->
        <div class="col-lg-7">
            <?php if ($product['cat_name']): ?>
            <div class="product-category mb-1"><?= sanitize($product['cat_name']) ?></div>
            <?php endif; ?>

            <h1 style="font-family:'Cormorant Garamond',serif;font-size:2rem;color:var(--primary);margin-bottom:0.5rem">
                <?= sanitize($product['name']) ?>
            </h1>

            <!-- Rating -->
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="d-flex align-items-center gap-1">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <i class="bi bi-star-fill" style="color:<?= $i <= $avgRating ? 'var(--accent)' : 'var(--border)' ?>;font-size:0.9rem"></i>
                    <?php endfor; ?>
                    <span class="ms-1 text-muted small">(<?= count($productReviews) ?> ulasan)</span>
                </div>
                <?php if ($product['stock'] > 0): ?>
                <span class="badge" style="background:var(--blush);color:var(--secondary);font-size:0.78rem">Tersedia</span>
                <?php else: ?>
                <span class="badge bg-danger">Stok Habis</span>
                <?php endif; ?>
            </div>

            <!-- Price -->
            <div class="mb-4">
                <?php if ($product['sale_price']): 
                    $discount = round((($product['price'] - $product['sale_price']) / $product['price']) * 100);
                ?>
                <div class="d-flex align-items-center gap-3">
                    <div class="detail-price" style="color:var(--rose)"><?= formatPrice($product['sale_price']) ?></div>
                    <div>
                        <span class="text-muted text-decoration-line-through me-2"><?= formatPrice($product['price']) ?></span>
                        <span class="badge-sale">Hemat <?= $discount ?>%</span>
                    </div>
                </div>
                <?php else: ?>
                <div class="detail-price"><?= formatPrice($product['price']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <p class="text-muted mb-4" style="line-height:1.8"><?= nl2br(sanitize($product['description'])) ?></p>

            <!-- Product Details -->
            <div class="row g-2 mb-4">
                <?php if ($product['material']): ?>
                <div class="col-6">
                    <div style="background:var(--cream);border-radius:8px;padding:0.75rem 1rem;">
                        <div style="font-size:0.75rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent);font-weight:600">Bahan</div>
                        <div style="font-weight:600;color:var(--primary);font-size:0.92rem"><?= sanitize($product['material']) ?></div>
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($product['size']): ?>
                <div class="col-6">
                    <div style="background:var(--cream);border-radius:8px;padding:0.75rem 1rem;">
                        <div style="font-size:0.75rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent);font-weight:600">Ukuran</div>
                        <div style="font-weight:600;color:var(--primary);font-size:0.92rem"><?= sanitize($product['size']) ?></div>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-6">
                    <div style="background:var(--cream);border-radius:8px;padding:0.75rem 1rem;">
                        <div style="font-size:0.75rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent);font-weight:600">Stok</div>
                        <div style="font-weight:600;color:var(--primary);font-size:0.92rem"><?= $product['stock'] ?> pcs</div>
                    </div>
                </div>
            </div>

            <!-- Quantity & Add to Cart -->
            <?php if ($product['stock'] > 0): ?>
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="qty-control">
                    <button class="qty-btn" onclick="changeQty(-1)">−</button>
                    <input type="number" class="qty-input" id="quantity" value="1" min="1" max="<?= $product['stock'] ?>">
                    <button class="qty-btn" onclick="changeQty(1)">+</button>
                </div>
                <div class="d-flex gap-2 flex-grow-1">
                    <button class="btn btn-cart-large" data-product-id="<?= $product['id'] ?>" data-require-login="<?= isLoggedIn() ? '0' : '1' ?>">
                        <i class="bi bi-bag-plus me-2"></i>Tambah ke Keranjang
                    </button>
                    <button 
                        class="btn btn-wishlist-large <?= $inWishlist ? 'active' : '' ?> btn-wishlist" 
                        data-product-id="<?= $product['id'] ?>"
                        title="Simpan ke Wishlist"
                    >
                        <i class="bi <?= $inWishlist ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                    </button>
                </div>
            </div>
            <?php else: ?>
            <div class="alert" style="background:var(--blush);border-color:var(--border);color:var(--secondary)">
                <i class="bi bi-exclamation-circle me-2"></i>Stok sedang habis. Silakan cek kembali nanti.
            </div>
            <?php endif; ?>

            <!-- Benefits -->
            <div class="d-flex flex-wrap gap-3">
                <?php
                $benefits = [
                    ['bi-truck', 'Gratis Ongkir', 'min. '.formatPrice(FREE_SHIPPING_MIN)],
                    ['bi-shield-check', 'Garansi', '100% Original'],
                    ['bi-arrow-return-left', 'Return', '7 Hari'],
                ];
                foreach ($benefits as $b):
                ?>
                <div class="d-flex align-items-center gap-2" style="font-size:0.82rem;color:var(--text-muted)">
                    <i class="bi <?= $b[0] ?>" style="color:var(--accent)"></i>
                    <span><strong style="color:var(--primary)"><?= $b[1] ?></strong> <?= $b[2] ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Share -->
            <div class="mt-4 pt-3 border-top d-flex align-items-center gap-3">
                <span class="text-muted small">Bagikan:</span>
                <a href="https://wa.me/?text=<?= urlencode($product['name'] . ' - ' . APP_URL . '/product.php?slug=' . $product['slug']) ?>" 
                   target="_blank" class="text-muted" title="WhatsApp">
                    <i class="bi bi-whatsapp fs-5"></i>
                </a>
                <a href="#" class="text-muted" title="Instagram"><i class="bi bi-instagram fs-5"></i></a>
                <button onclick="navigator.clipboard.writeText(window.location.href);showToast('Link disalin!')" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-link-45deg me-1"></i>Salin Link
                </button>
            </div>
        </div>
    </div>

    <!-- ===== PRODUCT REVIEWS ===== -->
    <div class="row mt-5">
        <div class="col-12">
            <ul class="nav nav-tabs mb-4" id="productTabs">
                <li class="nav-item">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#desc">Deskripsi</button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#reviews">
                        Ulasan (<?= count($productReviews) ?>)
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- Description Tab -->
                <div class="tab-pane fade show active" id="desc">
                    <div class="row">
                        <div class="col-lg-8">
                            <p class="text-muted" style="line-height:1.9"><?= nl2br(sanitize($product['description'])) ?></p>
                            <div class="mt-3">
                                <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary)">Detail Produk</h6>
                                <table class="table" style="font-size:0.9rem">
                                    <tbody>
                                        <?php if ($product['material']): ?><tr><td class="text-muted" width="30%">Bahan</td><td><?= sanitize($product['material']) ?></td></tr><?php endif; ?>
                                        <?php if ($product['size']): ?><tr><td class="text-muted">Ukuran</td><td><?= sanitize($product['size']) ?></td></tr><?php endif; ?>
                                        <tr><td class="text-muted">Stok</td><td><?= $product['stock'] ?> pcs</td></tr>
                                        <tr><td class="text-muted">SKU</td><td>AZR-<?= str_pad($product['id'], 4, '0', STR_PAD_LEFT) ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reviews Tab -->
                <div class="tab-pane fade" id="reviews">
                    <div class="row g-4">
                        <div class="col-lg-4">
                            <div style="background:var(--cream);border-radius:var(--radius);padding:2rem;text-align:center">
                                <div style="font-family:'Cormorant Garamond',serif;font-size:4rem;font-weight:700;color:var(--primary)"><?= number_format($avgRating, 1) ?></div>
                                <div class="stars mb-2" style="font-size:1.2rem">★★★★★</div>
                                <div class="text-muted small"><?= count($productReviews) ?> ulasan</div>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <?php if (empty($productReviews)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-chat-square-text" style="font-size:2.5rem;display:block;margin-bottom:1rem;opacity:0.4"></i>
                                Belum ada ulasan. Jadilah yang pertama!
                            </div>
                            <?php else: ?>
                            <?php foreach ($productReviews as $review): ?>
                            <div class="mb-3 pb-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div class="fw-semibold" style="color:var(--primary)"><?= sanitize($review['name'] ?? 'Pengguna') ?></div>
                                    <small class="text-muted"><?= date('d M Y', strtotime($review['created_at'])) ?></small>
                                </div>
                                <div class="stars mb-1" style="font-size:0.85rem"><?= str_repeat('★', $review['rating']) ?><?= str_repeat('☆', 5 - $review['rating']) ?></div>
                                <p class="text-muted mb-0" style="font-size:0.9rem"><?= sanitize($review['comment']) ?></p>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- Write Review (if logged in and purchased) -->
                            <?php if (isLoggedIn()): ?>
                            <div class="mt-3">
                                <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary)">Tulis Ulasan</h6>
                                <form action="<?= APP_URL ?>/review-action.php" method="POST">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Rating</label>
                                        <div class="d-flex gap-2">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="star<?= $i ?>"><?= $i ?>★</label>
                                            </div>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <textarea class="form-control" name="comment" rows="3" placeholder="Ceritakan pengalaman Anda..."></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-sm" style="background:var(--primary);color:var(--accent-light)">Kirim Ulasan</button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== RELATED PRODUCTS ===== -->
    <?php if (!empty($relatedProducts)): ?>
    <div class="mt-6 pt-5 border-top">
        <div class="section-header">
            <div class="section-eyebrow">Lihat Juga</div>
            <h3 class="section-title">Produk Serupa</h3>
            <div class="section-divider"></div>
        </div>
        <div class="row g-3">
            <?php foreach ($relatedProducts as $product): ?>
            <div class="col-6 col-md-3">
                <?php include 'includes/product-card.php'; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
