<?php
// Product card component - expects $product variable
// $product must have: id, name, slug, price, sale_price, image, cat_name, is_new
?>
<div class="product-card h-100">
    <div class="product-img-wrapper">
        <a href="<?= APP_URL ?>/product.php?slug=<?= urlencode($product['slug']) ?>">
            <img 
                src="<?= getProductImage($product['image']) ?>" 
                alt="<?= sanitize($product['name']) ?>" 
                class="product-img"
                loading="lazy"
            >
        </a>

        <!-- Badges -->
        <div class="product-badges">
            <?php if ($product['is_new']): ?>
            <span class="badge-new">NEW</span>
            <?php endif; ?>
            <?php if ($product['sale_price']): 
                $discount = round((($product['price'] - $product['sale_price']) / $product['price']) * 100);
            ?>
            <span class="badge-sale">-<?= $discount ?>%</span>
            <?php endif; ?>
        </div>

        <!-- Action Buttons -->
        <div class="product-actions">
            <button 
                class="product-action-btn btn-wishlist" 
                data-product-id="<?= $product['id'] ?>" 
                title="Tambah ke Wishlist"
            >
                <i class="bi bi-heart"></i>
            </button>
            <a 
                href="<?= APP_URL ?>/product.php?slug=<?= urlencode($product['slug']) ?>" 
                class="product-action-btn" 
                title="Lihat Detail"
            >
                <i class="bi bi-eye"></i>
            </a>
        </div>
    </div>

    <div class="product-info">
        <?php if (!empty($product['cat_name'])): ?>
        <div class="product-category"><?= sanitize($product['cat_name']) ?></div>
        <?php endif; ?>

        <a href="<?= APP_URL ?>/product.php?slug=<?= urlencode($product['slug']) ?>" class="text-decoration-none">
            <h6 class="product-name"><?= sanitize($product['name']) ?></h6>
        </a>

        <!-- Rating (mock) -->
        <div class="product-rating">
            <span class="stars">★★★★★</span>
            <span class="rating-count">(<?= rand(10, 85) ?>)</span>
        </div>

        <!-- Price -->
        <div class="product-price-group">
            <?php if ($product['sale_price']): ?>
            <span class="product-price product-price-sale"><?= formatPrice($product['sale_price']) ?></span>
            <span class="product-price-original"><?= formatPrice($product['price']) ?></span>
            <?php else: ?>
            <span class="product-price"><?= formatPrice($product['price']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Add to Cart Button -->
        <?php if ($product['stock'] > 0): ?>
        <button 
            class="btn btn-add-cart" 
            data-product-id="<?= $product['id'] ?>"
            data-require-login="<?= isLoggedIn() ? '0' : '1' ?>"
        >
            <i class="bi bi-bag-plus me-2"></i>Tambah ke Keranjang
        </button>
        <?php else: ?>
        <button class="btn btn-add-cart" disabled style="background:var(--border);color:var(--text-muted)">
            <i class="bi bi-x-circle me-2"></i>Stok Habis
        </button>
        <?php endif; ?>
    </div>
</div>
