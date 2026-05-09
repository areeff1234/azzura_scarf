<?php
require_once 'includes/config.php';
$db = getDB();

// Get filters from URL
$search = sanitize($_GET['q'] ?? '');
$categorySlug = sanitize($_GET['category'] ?? '');
$filter = sanitize($_GET['filter'] ?? '');
$sort = sanitize($_GET['sort'] ?? 'newest');
$minPrice = (int)($_GET['min_price'] ?? 0);
$maxPrice = (int)($_GET['max_price'] ?? 1000000);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = PRODUCTS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Build query
$where = ["p.status = 'active'"];
$params = [];

if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($categorySlug) {
    $where[] = "c.slug = ?";
    $params[] = $categorySlug;
}

if ($filter === 'featured') $where[] = "p.is_featured = 1";
if ($filter === 'new') $where[] = "p.is_new = 1";
if ($filter === 'sale') $where[] = "p.sale_price IS NOT NULL";

if ($minPrice > 0) { $where[] = "(COALESCE(p.sale_price, p.price)) >= ?"; $params[] = $minPrice; }
if ($maxPrice < 1000000) { $where[] = "(COALESCE(p.sale_price, p.price)) <= ?"; $params[] = $maxPrice; }

$whereSQL = implode(' AND ', $where);

$orderMap = [
    'newest'     => 'p.created_at DESC',
    'price_asc'  => 'COALESCE(p.sale_price, p.price) ASC',
    'price_desc' => 'COALESCE(p.sale_price, p.price) DESC',
    'popular'    => 'p.is_featured DESC, p.created_at DESC',
];
$orderSQL = $orderMap[$sort] ?? 'p.created_at DESC';

// Count total
$countStmt = $db->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE $whereSQL");
$countStmt->execute($params);
$totalProducts = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalProducts / $perPage);

// Fetch products
$stmt = $db->prepare("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE $whereSQL ORDER BY $orderSQL LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get all categories for sidebar
$categories = $db->query("SELECT c.*, COUNT(p.id) as cnt FROM categories c LEFT JOIN products p ON p.category_id = c.id AND p.status='active' GROUP BY c.id")->fetchAll();

// Page title
$pageTitle = $categorySlug ? ucwords(str_replace('-', ' ', $categorySlug)) : 'Semua Produk';
if ($search) $pageTitle = 'Pencarian: ' . $search;

include 'includes/header.php';
?>

<meta name="app-url" content="<?= APP_URL ?>">

<!-- Page Header -->
<div class="bg-white border-bottom py-4">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>">Beranda</a></li>
                <li class="breadcrumb-item active"><?= $pageTitle ?></li>
            </ol>
        </nav>
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;color:var(--primary)"><?= $pageTitle ?></h1>
                <p class="text-muted mb-0 mt-1" style="font-size:0.9rem"><?= $totalProducts ?> produk ditemukan</p>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">

        <!-- ===== SIDEBAR ===== -->
        <div class="col-lg-3">
            <!-- Category Filter -->
            <div class="filter-card">
                <div class="filter-title">Kategori</div>
                <a href="<?= APP_URL ?>/products.php" class="filter-item d-block text-decoration-none <?= !$categorySlug ? 'fw-semibold' : '' ?>" style="color:<?= !$categorySlug ? 'var(--secondary)' : 'inherit' ?>">
                    <i class="bi bi-grid me-2"></i>Semua Produk
                </a>
                <?php foreach ($categories as $cat): ?>
                <a href="<?= APP_URL ?>/products.php?category=<?= $cat['slug'] ?><?= $sort !== 'newest' ? '&sort='.$sort : '' ?>" 
                   class="filter-item d-block text-decoration-none <?= $categorySlug === $cat['slug'] ? 'fw-semibold' : '' ?>"
                   style="color:<?= $categorySlug === $cat['slug'] ? 'var(--secondary)' : 'inherit' ?>">
                    <i class="bi bi-chevron-right me-1 small"></i><?= sanitize($cat['name']) ?>
                    <span class="ms-auto text-muted" style="font-size:0.8rem">(<?= $cat['cnt'] ?>)</span>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- Price Filter -->
            <div class="filter-card">
                <div class="filter-title">Harga</div>
                <form id="priceFilterForm" method="GET" action="">
                    <?php if ($categorySlug): ?><input type="hidden" name="category" value="<?= $categorySlug ?>"> <?php endif; ?>
                    <?php if ($search): ?><input type="hidden" name="q" value="<?= $search ?>"> <?php endif; ?>
                    <?php if ($sort !== 'newest'): ?><input type="hidden" name="sort" value="<?= $sort ?>"> <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label small text-muted">Harga Minimum</label>
                        <input type="number" class="price-input w-100" name="min_price" value="<?= $minPrice ?>" placeholder="0" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted">Harga Maksimum</label>
                        <input type="number" class="price-input w-100" name="max_price" value="<?= $maxPrice < 1000000 ? $maxPrice : '' ?>" placeholder="1.000.000" min="0">
                    </div>
                    <button type="submit" class="btn w-100" style="background:var(--primary);color:var(--accent-light);font-size:0.88rem">Terapkan</button>
                </form>
            </div>

            <!-- Quick Filters -->
            <div class="filter-card">
                <div class="filter-title">Filter Cepat</div>
                <div class="d-flex flex-column gap-1">
                    <a href="<?= APP_URL ?>/products.php?filter=new" class="filter-item text-decoration-none">
                        <i class="bi bi-stars me-2"></i>Produk Terbaru
                    </a>
                    <a href="<?= APP_URL ?>/products.php?filter=sale" class="filter-item text-decoration-none">
                        <i class="bi bi-tag me-2"></i>Sedang Promo
                    </a>
                    <a href="<?= APP_URL ?>/products.php?filter=featured" class="filter-item text-decoration-none">
                        <i class="bi bi-gem me-2"></i>Produk Unggulan
                    </a>
                </div>
            </div>
        </div>

        <!-- ===== PRODUCTS GRID ===== -->
        <div class="col-lg-9">
            <!-- Toolbar -->
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                <div class="text-muted small">
                    Menampilkan <?= count($products) ?> dari <?= $totalProducts ?> produk
                    <?php if ($search): ?> untuk "<strong><?= $search ?></strong>"<?php endif; ?>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <label class="text-muted small me-2">Urutkan:</label>
                    <form method="GET">
                        <?php if ($categorySlug): ?><input type="hidden" name="category" value="<?= $categorySlug ?>"> <?php endif; ?>
                        <?php if ($search): ?><input type="hidden" name="q" value="<?= $search ?>"> <?php endif; ?>
                        <?php if ($filter): ?><input type="hidden" name="filter" value="<?= $filter ?>"> <?php endif; ?>
                        <select class="form-select form-select-sm" name="sort" onchange="this.form.submit()" style="min-width:160px">
                            <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Terbaru</option>
                            <option value="price_asc" <?= $sort==='price_asc'?'selected':'' ?>>Harga: Rendah ke Tinggi</option>
                            <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Harga: Tinggi ke Rendah</option>
                            <option value="popular" <?= $sort==='popular'?'selected':'' ?>>Terpopuler</option>
                        </select>
                    </form>
                </div>
            </div>

            <?php if (empty($products)): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-search"></i></div>
                <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary)">Produk Tidak Ditemukan</h4>
                <p class="text-muted">Coba kata kunci yang berbeda atau hapus filter yang diterapkan.</p>
                <a href="<?= APP_URL ?>/products.php" class="btn btn-outline-secondary mt-2">Lihat Semua Produk</a>
            </div>
            <?php else: ?>
            <div class="row g-3">
                <?php foreach ($products as $product): ?>
                <div class="col-6 col-md-4">
                    <?php include 'includes/product-card.php'; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <nav class="mt-5 d-flex justify-content-center">
                <ul class="pagination gap-1">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
