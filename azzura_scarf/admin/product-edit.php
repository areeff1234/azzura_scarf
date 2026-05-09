<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Edit Produk';

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM products WHERE id=?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { flashMessage('danger','Produk tidak ditemukan.'); redirect('/admin/products.php'); }

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = sanitize($_POST['name'] ?? '');
    $slug       = slugify($_POST['slug'] ?? $name);
    $desc       = sanitize($_POST['description'] ?? '');
    $price      = (float)($_POST['price'] ?? 0);
    $sale_price = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
    $stock      = (int)($_POST['stock'] ?? 0);
    $material   = sanitize($_POST['material'] ?? '');
    $size       = sanitize($_POST['size'] ?? '');
    $cat_id     = (int)($_POST['category_id'] ?? 0) ?: null;
    $featured   = isset($_POST['is_featured']) ? 1 : 0;
    $is_new     = isset($_POST['is_new']) ? 1 : 0;
    $status     = sanitize($_POST['status'] ?? 'active');
    $image      = $product['image'];

    if (!empty($_FILES['image']['name'])) {
        $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp'];
        if (in_array($ext, $allowed)) {
            $filename = uniqid('prod_') . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . 'products/' . $filename)) {
                // Delete old image
                if ($image && file_exists(UPLOAD_DIR . 'products/' . $image)) unlink(UPLOAD_DIR . 'products/' . $image);
                $image = $filename;
            }
        }
    }

    $db->prepare("UPDATE products SET category_id=?,name=?,slug=?,description=?,price=?,sale_price=?,stock=?,material=?,size=?,image=?,is_featured=?,is_new=?,status=? WHERE id=?")
       ->execute([$cat_id,$name,$slug,$desc,$price,$sale_price,$stock,$material,$size,$image,$featured,$is_new,$status,$id]);
    flashMessage('success','Produk berhasil diperbarui!');
    redirect('/admin/products.php');
}

include 'admin-header.php';
?>
<div class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Edit Produk</h4>
        <a href="<?= APP_URL ?>/admin/products.php" class="btn btn-outline-secondary btn-sm">← Kembali</a>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="bg-white border rounded-3 p-4 mb-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Informasi Produk</h6>
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Nama Produk *</label><input type="text" class="form-control" name="name" required value="<?= sanitize($product['name']) ?>"></div>
                        <div class="col-12"><label class="form-label">Slug URL</label><input type="text" class="form-control" name="slug" value="<?= sanitize($product['slug']) ?>"></div>
                        <div class="col-12"><label class="form-label">Deskripsi</label><textarea class="form-control" name="description" rows="5"><?= sanitize($product['description']) ?></textarea></div>
                        <div class="col-md-6"><label class="form-label">Bahan/Material</label><input type="text" class="form-control" name="material" value="<?= sanitize($product['material'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label">Ukuran</label><input type="text" class="form-control" name="size" value="<?= sanitize($product['size'] ?? '') ?>"></div>
                    </div>
                </div>
                <div class="bg-white border rounded-3 p-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Harga & Stok</h6>
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Harga Normal (Rp) *</label><input type="number" class="form-control" name="price" required min="0" step="1000" value="<?= $product['price'] ?>"></div>
                        <div class="col-md-4"><label class="form-label">Harga Promo (Rp)</label><input type="number" class="form-control" name="sale_price" min="0" step="1000" value="<?= $product['sale_price'] ?? '' ?>"></div>
                        <div class="col-md-4"><label class="form-label">Stok</label><input type="number" class="form-control" name="stock" min="0" value="<?= $product['stock'] ?>"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="bg-white border rounded-3 p-4 mb-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1rem">Gambar Produk</h6>
                    <img id="imagePreview" src="<?= getProductImage($product['image']) ?>" style="width:100%;height:200px;object-fit:cover;border-radius:8px;margin-bottom:1rem">
                    <input type="file" name="image" id="productImage" class="d-none" accept="image/*" onchange="previewImg(this)">
                    <button type="button" class="btn btn-outline-secondary w-100 btn-sm" onclick="document.getElementById('productImage').click()">Ganti Gambar</button>
                </div>
                <div class="bg-white border rounded-3 p-4 mb-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1rem">Pengaturan</h6>
                    <div class="mb-3"><label class="form-label">Kategori</label>
                        <select class="form-select" name="category_id">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $product['category_id']==$c['id']?'selected':'' ?>><?= sanitize($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="active" <?= $product['status']==='active'?'selected':'' ?>>Aktif</option>
                            <option value="inactive" <?= $product['status']==='inactive'?'selected':'' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_featured" id="feat" <?= $product['is_featured']?'checked':'' ?>><label class="form-check-label" for="feat">Produk Unggulan</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_new" id="isnew" <?= $product['is_new']?'checked':'' ?>><label class="form-check-label" for="isnew">Produk Baru</label></div>
                </div>
                <button type="submit" class="btn w-100" style="background:var(--primary);color:var(--accent-light);padding:0.85rem;font-weight:600">
                    <i class="bi bi-check-circle me-2"></i>Perbarui Produk
                </button>
            </div>
        </div>
    </form>
</div>
<script>
function previewImg(input) {
    if (input.files && input.files[0]) {
        const r = new FileReader();
        r.onload = e => document.getElementById('imagePreview').src = e.target.result;
        r.readAsDataURL(input.files[0]);
    }
}
</script>
<?php include 'admin-footer.php'; ?>
