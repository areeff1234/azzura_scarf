<?php
require_once 'includes/config.php';
if (!isLoggedIn()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Detail Pesanan';

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
$stmt->execute([$id, $_SESSION['user_id']]);
$order = $stmt->fetch();
if (!$order) { flashMessage('danger','Pesanan tidak ditemukan.'); redirect('/orders.php'); }

$items = $db->prepare("SELECT oi.*, p.image, p.slug FROM order_items oi LEFT JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
$items->execute([$id]);
$orderItems = $items->fetchAll();

include 'includes/header.php';
?>
<meta name="app-url" content="<?= APP_URL ?>">
<div class="bg-white border-bottom py-4">
    <div class="container">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="<?= APP_URL ?>">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= APP_URL ?>/orders.php">Pesanan Saya</a></li>
            <li class="breadcrumb-item active"><?= $order['order_number'] ?></li>
        </ol></nav>
        <h1 style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;color:var(--primary)">Detail Pesanan</h1>
    </div>
</div>
<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-8">
            <!-- Order Info -->
            <div class="bg-white border rounded-3 p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent)">No. Pesanan</div>
                        <div style="font-size:1.1rem;font-weight:700;color:var(--primary)"><?= $order['order_number'] ?></div>
                    </div>
                    <span class="status-badge status-<?= $order['order_status'] ?>"><?= ucfirst($order['order_status']) ?></span>
                </div>
                <div class="row g-3 text-muted" style="font-size:0.9rem">
                    <div class="col-md-6"><i class="bi bi-calendar me-2"></i><?= date('d M Y H:i', strtotime($order['created_at'])) ?></div>
                    <div class="col-md-6"><i class="bi bi-credit-card me-2"></i><?= strtoupper($order['payment_method']) ?></div>
                    <div class="col-12"><i class="bi bi-geo-alt me-2"></i><?= sanitize($order['address']) ?>, <?= sanitize($order['city']) ?>, <?= sanitize($order['province']) ?></div>
                    <?php if ($order['notes']): ?>
                    <div class="col-12"><i class="bi bi-chat me-2"></i><?= sanitize($order['notes']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Order Items -->
            <div class="bg-white border rounded-3 p-4">
                <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Produk yang Dipesan</h6>
                <?php foreach ($orderItems as $item): ?>
                <div class="d-flex gap-3 mb-3 pb-3 border-bottom">
                    <img src="<?= getProductImage($item['image'] ?? '') ?>" style="width:70px;height:85px;object-fit:cover;border-radius:8px;background:var(--blush)" alt="">
                    <div class="flex-grow-1">
                        <div class="fw-semibold" style="color:var(--primary)"><?= sanitize($item['product_name']) ?></div>
                        <div class="text-muted small">x<?= $item['quantity'] ?> × <?= formatPrice($item['price']) ?></div>
                    </div>
                    <div class="fw-bold" style="color:var(--primary)"><?= formatPrice($item['subtotal']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Summary -->
        <div class="col-lg-4">
            <div class="cart-summary">
                <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Ringkasan Pembayaran</h6>
                <div class="summary-row"><span class="text-muted">Subtotal</span><span><?= formatPrice($order['subtotal']) ?></span></div>
                <?php if ($order['discount'] > 0): ?><div class="summary-row"><span class="text-muted">Diskon</span><span style="color:var(--rose)">- <?= formatPrice($order['discount']) ?></span></div><?php endif; ?>
                <div class="summary-row"><span class="text-muted">Ongkos Kirim</span><span><?= $order['shipping_cost'] == 0 ? '<span style="color:var(--secondary)">GRATIS</span>' : formatPrice($order['shipping_cost']) ?></span></div>
                <div class="summary-row" style="border:none;padding-top:1rem;border-top:2px solid var(--border)">
                    <span class="summary-total">Total</span>
                    <span class="summary-total"><?= formatPrice($order['total']) ?></span>
                </div>
                <div class="mt-4 d-flex flex-column gap-2">
                    <?php if (in_array($order['order_status'], ['pending']) && $order['payment_method'] !== 'cod'): ?>
                    <div class="alert py-2" style="background:var(--blush);border:none;font-size:0.85rem;color:var(--secondary)">
                        <i class="bi bi-exclamation-circle me-1"></i>Segera lakukan pembayaran sebelum pesanan dibatalkan.
                    </div>
                    <?php endif; ?>
                    <a href="<?= APP_URL ?>/orders.php" class="btn btn-outline-secondary">← Kembali</a>
                    <a href="https://wa.me/6281234567890?text=Halo, saya ingin bertanya tentang pesanan <?= $order['order_number'] ?>" target="_blank"
                       class="btn" style="background:var(--primary);color:var(--accent-light)">
                        <i class="bi bi-whatsapp me-2"></i>Hubungi CS
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
