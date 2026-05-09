<?php
require_once 'includes/config.php';
if (!isLoggedIn()) { flashMessage('warning','Silakan login untuk melihat wishlist.'); redirect('/login.php'); }
$db = getDB();
$pageTitle = 'Wishlist';

$stmt = $db->prepare("SELECT p.*, c.name as cat_name FROM wishlist w JOIN products p ON w.product_id=p.id LEFT JOIN categories c ON p.category_id=c.id WHERE w.user_id=? ORDER BY w.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$wishlist = $stmt->fetchAll();

include 'includes/header.php';
?>
<meta name="app-url" content="<?= APP_URL ?>">
<div class="bg-white border-bottom py-4">
    <div class="container">
        <h1 style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;color:var(--primary)"><i class="bi bi-heart me-2"></i>Wishlist</h1>
        <p class="text-muted mb-0 small"><?= count($wishlist) ?> produk tersimpan</p>
    </div>
</div>
<div class="container py-5">
    <?php if (empty($wishlist)): ?>
    <div class="empty-state">
        <div class="empty-state-icon"><i class="bi bi-heart"></i></div>
        <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary)">Wishlist Kosong</h4>
        <p class="text-muted">Simpan produk favorit Anda agar mudah ditemukan!</p>
        <a href="<?= APP_URL ?>/products.php" class="btn mt-2" style="background:var(--primary);color:var(--accent-light);padding:0.75rem 2rem">Jelajahi Produk</a>
    </div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($wishlist as $product): ?>
        <div class="col-6 col-md-4 col-lg-3">
            <?php include 'includes/product-card.php'; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
