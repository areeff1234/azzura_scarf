<?php
require_once 'includes/config.php';
$db = getDB();
$pageTitle = 'Checkout';

// Wajib login untuk checkout
if (!isLoggedIn()) {
    flashMessage('warning', 'Kamu harus login dulu untuk melanjutkan checkout.');
    redirect('/login.php?as=user');
}

// Get cart items
if (isLoggedIn()) {
    $stmt = $db->prepare("SELECT c.*, p.name, p.image, p.stock, COALESCE(p.sale_price,p.price) as unit_price, p.slug FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=?");
    $stmt->execute([$_SESSION['user_id']]);
} else {
    $stmt = $db->prepare("SELECT c.*, p.name, p.image, p.stock, COALESCE(p.sale_price,p.price) as unit_price, p.slug FROM cart c JOIN products p ON c.product_id=p.id WHERE c.session_id=?");
    $stmt->execute([session_id()]);
}
$cartItems = $stmt->fetchAll();
if (empty($cartItems)) redirect('/cart.php');

$subtotal = array_sum(array_map(fn($i) => $i['unit_price'] * $i['quantity'], $cartItems));
$discount = $_SESSION['discount'] ?? 0;
$shipping = $subtotal >= FREE_SHIPPING_MIN ? 0 : SHIPPING_COST;
$total = $subtotal - $discount + $shipping;

$user = isLoggedIn() ? getCurrentUser() : null;

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = sanitize($_POST['name'] ?? '');
    $email   = sanitize($_POST['email'] ?? '');
    $phone   = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city    = sanitize($_POST['city'] ?? '');
    $province= sanitize($_POST['province'] ?? '');
    $postal  = sanitize($_POST['postal_code'] ?? '');
    $payment = sanitize($_POST['payment_method'] ?? '');
    $notes   = sanitize($_POST['notes'] ?? '');

    if (!$name || !$email || !$address || !$city || !$payment) {
        flashMessage('danger', 'Harap lengkapi semua data yang diperlukan.');
    } else {
        $orderNumber = generateOrderNumber();
        $db->prepare("INSERT INTO orders (order_number,user_id,name,email,phone,address,city,province,postal_code,subtotal,shipping_cost,discount,total,payment_method,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
           ->execute([$orderNumber, $_SESSION['user_id'] ?? null, $name, $email, $phone, $address, $city, $province, $postal, $subtotal, $shipping, $discount, $total, $payment, $notes]);
        $orderId = $db->lastInsertId();

        foreach ($cartItems as $item) {
            $db->prepare("INSERT INTO order_items (order_id,product_id,product_name,price,quantity,subtotal) VALUES (?,?,?,?,?,?)")
               ->execute([$orderId, $item['product_id'], $item['name'], $item['unit_price'], $item['quantity'], $item['unit_price'] * $item['quantity']]);
            $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$item['quantity'], $item['product_id']]);
        }

        // Update coupon usage
        if (isset($_SESSION['coupon_id'])) {
            $db->prepare("UPDATE coupons SET used = used + 1 WHERE id = ?")->execute([$_SESSION['coupon_id']]);
        }

        // Clear cart
        if (isLoggedIn()) $db->prepare("DELETE FROM cart WHERE user_id=?")->execute([$_SESSION['user_id']]);
        else $db->prepare("DELETE FROM cart WHERE session_id=?")->execute([session_id()]);
        unset($_SESSION['discount'], $_SESSION['coupon_code'], $_SESSION['coupon_id']);

        redirect('/order-success.php?order=' . $orderNumber);
    }
}

include 'includes/header.php';
?>
<meta name="app-url" content="<?= APP_URL ?>">

<div class="bg-white border-bottom py-4">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="<?= APP_URL ?>">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= APP_URL ?>/cart.php">Keranjang</a></li>
            <li class="breadcrumb-item active">Checkout</li>
        </ol></nav>
        <h1 style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;color:var(--primary)">Checkout</h1>
    </div>
</div>

<div class="container py-5">
    <form method="POST">
        <div class="row g-4">
            <!-- Left: Form -->
            <div class="col-lg-7">
                <!-- Shipping Info -->
                <div class="bg-white border rounded-3 p-4 mb-4">
                    <h5 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">
                        <i class="bi bi-geo-alt me-2"></i>Informasi Pengiriman
                    </h5>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Nama Lengkap *</label>
                            <input type="text" class="form-control" name="name" required value="<?= sanitize($user['name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required value="<?= sanitize($user['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">No. HP / WhatsApp</label>
                            <input type="tel" class="form-control" name="phone" value="<?= sanitize($user['phone'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat Lengkap *</label>
                            <textarea class="form-control" name="address" rows="3" required><?= sanitize($user['address'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kota *</label>
                            <input type="text" class="form-control" name="city" required value="<?= sanitize($user['city'] ?? '') ?>">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Provinsi</label>
                            <input type="text" class="form-control" name="province" value="<?= sanitize($user['province'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Kode Pos</label>
                            <input type="text" class="form-control" name="postal_code" value="<?= sanitize($user['postal_code'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Catatan Pesanan</label>
                            <textarea class="form-control" name="notes" rows="2" placeholder="Instruksi khusus, warna yang diinginkan, dll..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="bg-white border rounded-3 p-4">
                    <h5 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">
                        <i class="bi bi-credit-card me-2"></i>Metode Pembayaran *
                    </h5>
                    <div class="row g-3">
                        <?php
                        $payments = [
                            ['bca', 'Transfer BCA', 'bi-bank'],
                            ['mandiri', 'Transfer Mandiri', 'bi-bank2'],
                            ['bni', 'Transfer BNI', 'bi-bank'],
                            ['gopay', 'GoPay', 'bi-phone'],
                            ['ovo', 'OVO', 'bi-phone'],
                            ['dana', 'DANA', 'bi-wallet2'],
                            ['cod', 'COD (Bayar di Tempat)', 'bi-cash-coin'],
                        ];
                        foreach ($payments as $p):
                        ?>
                        <div class="col-6 col-md-4">
                            <label class="d-block cursor-pointer">
                                <input type="radio" name="payment_method" value="<?= $p[0] ?>" class="d-none payment-radio" <?= $p[0]==='bca'?'checked':'' ?>>
                                <div class="payment-option p-3 border rounded-3 text-center" style="cursor:pointer;transition:all 0.2s">
                                    <i class="bi <?= $p[2] ?> d-block mb-1" style="font-size:1.4rem;color:var(--secondary)"></i>
                                    <span style="font-size:0.82rem;font-weight:500;color:var(--primary)"><?= $p[1] ?></span>
                                </div>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Summary -->
            <div class="col-lg-5">
                <div class="cart-summary">
                    <h5 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Ringkasan Pesanan</h5>

                    <!-- Items -->
                    <div class="mb-3">
                        <?php foreach ($cartItems as $item): ?>
                        <div class="d-flex gap-3 mb-3 pb-3 border-bottom">
                            <img src="<?= getProductImage($item['image']) ?>" style="width:56px;height:70px;object-fit:cover;border-radius:8px;background:var(--blush)" alt="">
                            <div class="flex-grow-1">
                                <div style="font-size:0.88rem;font-weight:600;color:var(--primary)"><?= sanitize($item['name']) ?></div>
                                <div style="font-size:0.82rem;color:var(--text-muted)">x<?= $item['quantity'] ?></div>
                                <div style="font-size:0.9rem;font-weight:700;color:var(--secondary)"><?= formatPrice($item['unit_price'] * $item['quantity']) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="summary-row"><span class="text-muted">Subtotal</span><span><?= formatPrice($subtotal) ?></span></div>
                    <?php if ($discount > 0): ?><div class="summary-row"><span class="text-muted">Diskon</span><span style="color:var(--rose)">- <?= formatPrice($discount) ?></span></div><?php endif; ?>
                    <div class="summary-row">
                        <span class="text-muted">Ongkos Kirim</span>
                        <span><?= $shipping == 0 ? '<span style="color:var(--secondary)">GRATIS</span>' : formatPrice($shipping) ?></span>
                    </div>
                    <div class="summary-row" style="border:none;padding-top:1rem;margin-top:0.5rem;border-top:2px solid var(--border)">
                        <span class="summary-total">Total Pembayaran</span>
                        <span class="summary-total" style="color:var(--primary)"><?= formatPrice($total) ?></span>
                    </div>

                    <button type="submit" class="btn w-100 mt-3" style="background:var(--primary);color:var(--accent-light);padding:0.9rem;font-weight:600;font-size:0.95rem;letter-spacing:0.5px">
                        <i class="bi bi-bag-check me-2"></i>Konfirmasi Pesanan
                    </button>
                    <div class="text-center text-muted mt-2" style="font-size:0.8rem">
                        <i class="bi bi-shield-lock me-1"></i>Transaksi Aman & Terjamin
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
.payment-radio:checked + .payment-option {
    border-color: var(--accent) !important;
    background: var(--blush);
}
.payment-option:hover { border-color: var(--accent-light) !important; background: var(--cream); }
</style>
<script>
document.querySelectorAll('.payment-radio').forEach(r => {
    r.addEventListener('change', () => {
        document.querySelectorAll('.payment-option').forEach(o => o.style.borderColor = '');
        if (r.checked) r.nextElementSibling.style.borderColor = 'var(--accent)';
    });
    if (r.checked) r.nextElementSibling.style.borderColor = 'var(--accent)';
});
</script>
<?php include 'includes/footer.php'; ?>
