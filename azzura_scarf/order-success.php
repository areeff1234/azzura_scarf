<?php
require_once 'includes/config.php';
$db = getDB();
$pageTitle = 'Pesanan Berhasil';

$orderNumber = sanitize($_GET['order'] ?? '');
if (!$orderNumber) redirect('/');

$stmt = $db->prepare("SELECT o.*, GROUP_CONCAT(oi.product_name SEPARATOR ', ') as items FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id WHERE o.order_number=? GROUP BY o.id");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();
if (!$order) redirect('/');

include 'includes/header.php';
?>
<meta name="app-url" content="<?= APP_URL ?>">

<div class="container py-6" style="padding-top:5rem;padding-bottom:5rem">
    <div class="row justify-content-center">
        <div class="col-lg-6 text-center">

            <!-- Success Animation -->
            <div class="mb-4" style="width:100px;height:100px;background:linear-gradient(135deg,var(--secondary),var(--accent));border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto;box-shadow:0 20px 50px rgba(139,94,82,0.3)">
                <i class="bi bi-check-lg text-white" style="font-size:3rem"></i>
            </div>

            <h1 style="font-family:'Cormorant Garamond',serif;font-size:2.5rem;color:var(--primary)">Pesanan Berhasil!</h1>
            <p class="text-muted mb-4">Terima kasih telah berbelanja di <strong>Azzura Scarf</strong>. Pesanan Anda sedang kami proses.</p>

            <!-- Order Card -->
            <div class="bg-white border rounded-3 p-4 mb-4 text-start">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                    <div>
                        <div style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent)">No. Pesanan</div>
                        <div style="font-size:1.1rem;font-weight:700;color:var(--primary)"><?= $order['order_number'] ?></div>
                    </div>
                    <span class="status-badge status-pending">Menunggu Pembayaran</span>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <div class="text-muted small">Nama</div>
                        <div class="fw-semibold"><?= sanitize($order['name']) ?></div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted small">Metode Bayar</div>
                        <div class="fw-semibold text-uppercase"><?= sanitize($order['payment_method']) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small">Alamat Pengiriman</div>
                        <div class="fw-semibold"><?= sanitize($order['address']) ?>, <?= sanitize($order['city']) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small">Produk</div>
                        <div class="fw-semibold"><?= sanitize($order['items']) ?></div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <span class="fw-semibold">Total Pembayaran</span>
                    <span style="font-size:1.2rem;font-weight:700;color:var(--primary);font-family:'Cormorant Garamond',serif"><?= formatPrice($order['total']) ?></span>
                </div>
            </div>

            <!-- Payment Instructions -->
            <?php if ($order['payment_method'] !== 'cod'): ?>
            <div class="bg-white border rounded-3 p-4 mb-4 text-start" style="border-left:4px solid var(--accent) !important">
                <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary)"><i class="bi bi-info-circle me-2 text-accent"></i>Instruksi Pembayaran</h6>
                <p class="text-muted small mb-2">Lakukan pembayaran dalam <strong>24 jam</strong> ke:</p>
                <div class="fw-bold text-uppercase" style="color:var(--primary)"><?= sanitize($order['payment_method']) ?></div>
                <div class="mt-1" style="font-size:0.9rem">No. Rekening: <strong>1234 5678 9012</strong> a.n. Azzura Scarf</div>
                <div class="mt-1" style="font-size:0.9rem">Total: <strong><?= formatPrice($order['total']) ?></strong></div>
                <small class="text-muted mt-2 d-block">Konfirmasi pembayaran via WhatsApp: <a href="https://wa.me/6281234567890">+62 812-3456-7890</a></small>
            </div>
            <?php else: ?>
            <div class="alert" style="background:var(--blush);border-color:var(--border);color:var(--secondary)">
                <i class="bi bi-cash-coin me-2"></i>Bayar saat barang tiba. Siapkan uang pas senilai <strong><?= formatPrice($order['total']) ?></strong>.
            </div>
            <?php endif; ?>

            <div class="d-flex gap-3 justify-content-center">
                <a href="<?= APP_URL ?>/orders.php" class="btn" style="background:var(--primary);color:var(--accent-light);padding:0.75rem 2rem">
                    <i class="bi bi-box me-2"></i>Lihat Pesanan
                </a>
                <a href="<?= APP_URL ?>/products.php" class="btn btn-outline-secondary" style="padding:0.75rem 2rem">
                    Lanjut Belanja
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
