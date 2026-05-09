<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Manajemen Produk';

// Handle delete
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM products WHERE id=?")->execute([(int)$_GET['delete']]);
    flashMessage('success','Produk berhasil dihapus.');
    redirect('/admin/products.php');
}

// Filter & search
$search = sanitize($_GET['q'] ?? '');
$cat    = (int)($_GET['cat'] ?? 0);
$where  = ["1=1"];
$params = [];
if ($search) { $where[] = "p.name LIKE ?"; $params[] = "%$search%"; }
if ($cat)    { $where[] = "p.category_id = ?"; $params[] = $cat; }
$whereSQL = implode(' AND ', $where);

$products = $db->prepare("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE $whereSQL ORDER BY p.created_at DESC LIMIT 100");
$products->execute($params);
$products = $products->fetchAll();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

include 'admin-header.php';
?>
<div class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Produk</h4>
            <p class="text-muted small mb-0"><?= count($products) ?> produk ditemukan</p>
        </div>
        <a href="<?= APP_URL ?>/admin/product-add.php" class="btn" style="background:var(--primary);color:var(--accent-light)">
            <i class="bi bi-plus-lg me-2"></i>Tambah Produk
        </a>
    </div>

    <!-- Filter -->
    <div class="bg-white border rounded-3 p-3 mb-4">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5"><input type="text" class="form-control" name="q" placeholder="Cari produk..." value="<?= $search ?>"></div>
            <div class="col-md-4">
                <select class="form-select" name="cat">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $cat==$c['id']?'selected':'' ?>><?= sanitize($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn flex-fill" style="background:var(--primary);color:var(--accent-light)">Filter</button>
                <a href="<?= APP_URL ?>/admin/products.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white border rounded-3">
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:0.88rem">
                <thead style="background:var(--cream)">
                    <tr>
                        <th class="py-3 px-4 border-0">Produk</th>
                        <th class="py-3 px-4 border-0">Kategori</th>
                        <th class="py-3 px-4 border-0">Harga</th>
                        <th class="py-3 px-4 border-0">Stok</th>
                        <th class="py-3 px-4 border-0">Status</th>
                        <th class="py-3 px-4 border-0">Featured</th>
                        <th class="py-3 px-4 border-0">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($products)): ?>
                <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada produk ditemukan.</td></tr>
                <?php endif; ?>
                <?php foreach ($products as $p): ?>
                <tr style="border-top:1px solid var(--border)">
                    <td class="py-3 px-4">
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= getProductImage($p['image']) ?>" style="width:44px;height:55px;object-fit:cover;border-radius:6px;background:var(--blush)" alt="">
                            <div>
                                <div class="fw-semibold" style="color:var(--primary)"><?= sanitize($p['name']) ?></div>
                                <div class="text-muted" style="font-size:0.78rem">SKU: AZR-<?= str_pad($p['id'],4,'0',STR_PAD_LEFT) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="py-3 px-4 text-muted"><?= sanitize($p['cat_name'] ?? '-') ?></td>
                    <td class="py-3 px-4">
                        <?php if ($p['sale_price']): ?>
                        <div style="color:var(--rose);font-weight:600"><?= formatPrice($p['sale_price']) ?></div>
                        <div class="text-muted text-decoration-line-through" style="font-size:0.78rem"><?= formatPrice($p['price']) ?></div>
                        <?php else: ?>
                        <div class="fw-semibold"><?= formatPrice($p['price']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 px-4">
                        <?php
                        if ($p['stock'] > 10) { $sbg = 'var(--blush)'; $sfg = 'var(--secondary)'; }
                        elseif ($p['stock'] > 0) { $sbg = '#fff3cd'; $sfg = '#856404'; }
                        else { $sbg = '#f8d7da'; $sfg = '#842029'; }
                        ?>
                        <span class="badge" style="background:<?= $sbg ?>;color:<?= $sfg ?>"><?= $p['stock'] ?></span>
                    </td>
                    <td class="py-3 px-4"><span class="status-badge status-<?= $p['status']==='active'?'shipped':'cancelled' ?>"><?= $p['status'] ?></span></td>
                    <td class="py-3 px-4">
                        <?php if ($p['is_featured']): ?><i class="bi bi-star-fill" style="color:var(--accent)"></i><?php else: ?><i class="bi bi-star" style="color:var(--border)"></i><?php endif; ?>
                    </td>
                    <td class="py-3 px-4">
                        <div class="d-flex gap-1">
                            <a href="<?= APP_URL ?>/admin/product-edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <a href="?delete=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirmDelete('Hapus produk ini?')">Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'admin-footer.php'; ?>
