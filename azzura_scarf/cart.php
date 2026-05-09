<?php
require_once 'includes/config.php';
$db = getDB();
$pageTitle = 'Keranjang Belanja';

// Wajib login untuk lihat keranjang
if (!isLoggedIn()) {
    flashMessage('info', 'Silakan login terlebih dahulu untuk melihat keranjang belanja.');
    redirect('/login.php?as=user');
}

// Get cart items
if (isLoggedIn()) {
    $stmt = $db->prepare("SELECT c.*, p.name, p.image, p.stock, 
        COALESCE(p.sale_price, p.price) as unit_price, p.slug
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
} else {
    $stmt = $db->prepare("SELECT c.*, p.name, p.image, p.stock, 
        COALESCE(p.sale_price, p.price) as unit_price, p.slug
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.session_id = ?");
    $stmt->execute([session_id()]);
}
$cartItems = $stmt->fetchAll();

// Calculate totals
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['unit_price'] * $item['quantity'];
}

$discount = $_SESSION['discount'] ?? 0;
$shipping = $subtotal >= FREE_SHIPPING_MIN ? 0 : SHIPPING_COST;
$total = $subtotal - $discount + $shipping;

include 'includes/header.php';
?>

<meta name="app-url" content="<?= APP_URL ?>">

<!-- Header -->
<div class="bg-white border-bottom py-4">
    <div class="container">
        <h1 style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;color:var(--primary)">
            <i class="bi bi-bag me-2"></i>Keranjang Belanja
        </h1>
        <p class="text-muted mb-0 small"><?= count($cartItems) ?> produk dalam keranjang</p>
    </div>
</div>

<div class="container py-5">
    <?php if (empty($cartItems)): ?>
    <!-- Empty Cart -->
    <div class="empty-state">
        <div class="empty-state-icon"><i class="bi bi-bag"></i></div>
        <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary)">Keranjang Masih Kosong</h4>
        <p class="text-muted">Yuk, temukan hijab cantik pilihan Anda!</p>
        <a href="<?= APP_URL ?>/products.php" class="btn mt-2" style="background:var(--primary);color:var(--accent-light);padding:0.75rem 2rem">
            <i class="bi bi-arrow-left me-2"></i>Mulai Belanja
        </a>
    </div>

    <?php else: ?>
    <div class="row g-4">
        <!-- Cart Items -->
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h6 class="mb-0" style="color:var(--primary)">Produk yang Dipilih</h6>
                <a href="<?= APP_URL ?>/products.php" class="text-muted small text-decoration-none">
                    <i class="bi bi-arrow-left me-1"></i>Lanjutkan Belanja
                </a>
            </div>

            <?php foreach ($cartItems as $item): ?>
            <div class="cart-item">
                <a href="<?= APP_URL ?>/product.php?slug=<?= urlencode($item['slug']) ?>">
                    <img src="<?= getProductImage($item['image']) ?>" class="cart-item-img" alt="<?= sanitize($item['name']) ?>">
                </a>
                <div class="flex-grow-1">
                    <a href="<?= APP_URL ?>/product.php?slug=<?= urlencode($item['slug']) ?>" class="text-decoration-none">
                        <div class="cart-item-name"><?= sanitize($item['name']) ?></div>
                    </a>
                    <div class="text-accent fw-semibold mt-1"><?= formatPrice($item['unit_price']) ?></div>
                    
                    <div class="d-flex align-items-center justify-content-between mt-3">
                        <!-- Quantity -->
                        <div class="qty-control">
                            <button class="qty-btn cart-qty-btn" data-cart-id="<?= $item['id'] ?>" data-action="decrease">−</button>
                            <input type="text" class="qty-input" value="<?= $item['quantity'] ?>" readonly>
                            <button class="qty-btn cart-qty-btn" data-cart-id="<?= $item['id'] ?>" data-action="increase" 
                                    <?= $item['quantity'] >= $item['stock'] ? 'disabled' : '' ?>>+</button>
                        </div>
                        
                        <!-- Subtotal & Remove -->
                        <div class="d-flex align-items-center gap-3">
                            <div class="fw-bold" style="color:var(--primary)"><?= formatPrice($item['unit_price'] * $item['quantity']) ?></div>
                            <button class="btn-remove-cart" data-cart-id="<?= $item['id'] ?>" 
                                    style="background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px 8px;border-radius:6px;transition:all 0.2s"
                                    onmouseover="this.style.color='var(--rose)'" onmouseout="this.style.color='var(--text-muted)'">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Order Summary -->
        <div class="col-lg-4">
            <div class="cart-summary">
                <h5 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Ringkasan Pesanan</h5>

                <div class="summary-row">
                    <span class="text-muted">Subtotal</span>
                    <span><?= formatPrice($subtotal) ?></span>
                </div>

                <?php if ($discount > 0): ?>
                <div class="summary-row">
                    <span class="text-muted">Diskon</span>
                    <span style="color:var(--rose)">- <?= formatPrice($discount) ?></span>
                </div>
                <?php endif; ?>

                <div class="summary-row">
                    <span class="text-muted">Ongkos Kirim</span>
                    <span>
                        <?php if ($shipping == 0): ?>
                        <span style="color:var(--secondary)">GRATIS</span>
                        <?php else: ?>
                        <?= formatPrice($shipping) ?>
                        <?php endif; ?>
                    </span>
                </div>

                <?php if ($subtotal < FREE_SHIPPING_MIN): ?>
                <div class="mb-3 p-2 rounded" style="background:var(--blush);font-size:0.82rem;color:var(--secondary)">
                    <i class="bi bi-truck me-1"></i>
                    Tambah <?= formatPrice(FREE_SHIPPING_MIN - $subtotal) ?> lagi untuk gratis ongkir!
                </div>
                <?php endif; ?>

                <div class="summary-row" style="border:none;padding-top:1rem;margin-top:0.5rem;border-top:2px solid var(--border)">
                    <span class="summary-total">Total</span>
                    <span class="summary-total" style="color:var(--primary)"><?= formatPrice($total) ?></span>
                </div>

                <!-- Coupon -->
                <div class="mb-3 mt-3">
                    <div class="input-group">
                        <input type="text" class="form-control" id="couponCode" placeholder="Kode kupon..." 
                               value="<?= sanitize($_SESSION['coupon_code'] ?? '') ?>">
                        <button class="btn btn-outline-secondary" id="applyCoupon" style="border-color:var(--border)">Pakai</button>
                    </div>
                    <?php if (isset($_SESSION['coupon_code'])): ?>
                    <small style="color:var(--secondary)"><i class="bi bi-check-circle me-1"></i>Kupon "<?= $_SESSION['coupon_code'] ?>" aktif</small>
                    <?php endif; ?>
                </div>

                <a href="<?= APP_URL ?>/checkout.php" class="btn w-100 mb-3" 
                   style="background:var(--primary);color:var(--accent-light);padding:0.85rem;font-weight:600;font-size:0.95rem;letter-spacing:0.5px">
                    Lanjut ke Checkout <i class="bi bi-arrow-right ms-2"></i>
                </a>

                <div class="text-center text-muted" style="font-size:0.8rem">
                    <i class="bi bi-shield-check me-1"></i>Transaksi Aman & Terenkripsi
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
