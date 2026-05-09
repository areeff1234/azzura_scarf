<?php
require_once 'includes/config.php';
if (!isLoggedIn()) { flashMessage('warning','Silakan login terlebih dahulu.'); redirect('/login.php'); }
$db = getDB();
$pageTitle = 'Pesanan Saya';

$orders = $db->prepare("SELECT o.*, COUNT(oi.id) as item_count FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id WHERE o.user_id=? GROUP BY o.id ORDER BY o.created_at DESC");
$orders->execute([$_SESSION['user_id']]);
$orders = $orders->fetchAll();

include 'includes/header.php';
?>
<meta name="app-url" content="<?= APP_URL ?>">
<div class="bg-white border-bottom py-4">
    <div class="container">
        <h1 style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;color:var(--primary)"><i class="bi bi-box me-2"></i>Pesanan Saya</h1>
    </div>
</div>
<div class="container py-5">
    <?php if (empty($orders)): ?>
    <div class="empty-state">
        <div class="empty-state-icon"><i class="bi bi-box"></i></div>
        <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary)">Belum Ada Pesanan</h4>
        <p class="text-muted">Yuk mulai belanja produk hijab favoritmu!</p>
        <a href="<?= APP_URL ?>/products.php" class="btn mt-2" style="background:var(--primary);color:var(--accent-light);padding:0.75rem 2rem">Mulai Belanja</a>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table bg-white border rounded-3" style="border-collapse:separate;border-spacing:0">
            <thead style="background:var(--cream)">
                <tr>
                    <th class="py-3 px-4" style="font-size:0.82rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent);font-weight:600;border:none">No. Pesanan</th>
                    <th class="py-3 px-4" style="font-size:0.82rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent);font-weight:600;border:none">Tanggal</th>
                    <th class="py-3 px-4" style="font-size:0.82rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent);font-weight:600;border:none">Produk</th>
                    <th class="py-3 px-4" style="font-size:0.82rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent);font-weight:600;border:none">Total</th>
                    <th class="py-3 px-4" style="font-size:0.82rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent);font-weight:600;border:none">Status</th>
                    <th class="py-3 px-4" style="font-size:0.82rem;text-transform:uppercase;letter-spacing:1px;color:var(--accent);font-weight:600;border:none">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
            <tr style="border-top:1px solid var(--border)">
                <td class="py-3 px-4"><strong style="color:var(--primary)"><?= $order['order_number'] ?></strong></td>
                <td class="py-3 px-4 text-muted" style="font-size:0.9rem"><?= date('d M Y', strtotime($order['created_at'])) ?></td>
                <td class="py-3 px-4 text-muted" style="font-size:0.9rem"><?= $order['item_count'] ?> item</td>
                <td class="py-3 px-4 fw-bold" style="color:var(--primary)"><?= formatPrice($order['total']) ?></td>
                <td class="py-3 px-4">
                    <span class="status-badge status-<?= $order['order_status'] ?>"><?= ucfirst($order['order_status']) ?></span>
                </td>
                <td class="py-3 px-4">
                    <a href="<?= APP_URL ?>/order-detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
