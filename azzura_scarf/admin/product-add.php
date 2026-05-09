<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Tambah Produk';

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$product = ['id'=>0,'name'=>'','slug'=>'','description'=>'','price'=>'','sale_price'=>'','stock'=>0,'material'=>'','size'=>'','image'=>'','category_id'=>'','is_featured'=>0,'is_new'=>1,'status'=>'active'];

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
    $image      = '';

    // Handle upload
    if (!empty($_FILES['image']['name'])) {
        $ext    = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp'];
        if (in_array($ext, $allowed)) {
            $filename = uniqid('prod_') . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . 'products/' . $filename);
            $image = $filename;
        } else {
            flashMessage('danger','Format gambar tidak didukung.');
        }
    }

    if ($name && $price > 0) {
        $db->prepare("INSERT INTO products (category_id,name,slug,description,price,sale_price,stock,material,size,image,is_featured,is_new,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
           ->execute([$cat_id,$name,$slug,$desc,$price,$sale_price,$stock,$material,$size,$image,$featured,$is_new,$status]);
        flashMessage('success','Produk berhasil ditambahkan!');
        redirect('/admin/products.php');
    } else {
        flashMessage('danger','Nama dan harga wajib diisi.');
    }
}

include 'admin-header.php';
?>
<div class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Tambah Produk Baru</h4>
        <a href="<?= APP_URL ?>/admin/products.php" class="btn btn-outline-secondary btn-sm">← Kembali</a>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="bg-white border rounded-3 p-4 mb-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Informasi Produk</h6>
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Nama Produk *</label><input type="text" class="form-control" name="name" required placeholder="Nama produk" oninput="this.form.querySelector('[name=slug]').value = this.value.toLowerCase().replace(/[^a-z0-9\s-]/g,'').replace(/[\s]+/g,'-')"></div>
                        <div class="col-12"><label class="form-label">Slug URL</label><input type="text" class="form-control" name="slug" placeholder="otomatis dari nama"></div>
                        <div class="col-12"><label class="form-label">Deskripsi</label><textarea class="form-control" name="description" rows="5" placeholder="Deskripsi lengkap produk..."></textarea></div>
                        <div class="col-md-6"><label class="form-label">Bahan/Material</label><input type="text" class="form-control" name="material" placeholder="cth: Voal, Wolfis, Silk"></div>
                        <div class="col-md-6"><label class="form-label">Ukuran</label><input type="text" class="form-control" name="size" placeholder="cth: 115x115 cm, All Size"></div>
                    </div>
                </div>

                <div class="bg-white border rounded-3 p-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Harga & Stok</h6>
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Harga Normal (Rp) *</label><input type="number" class="form-control" name="price" required min="0" step="1000" placeholder="0"></div>
                        <div class="col-md-4"><label class="form-label">Harga Promo (Rp)</label><input type="number" class="form-control" name="sale_price" min="0" step="1000" placeholder="Kosongkan jika tidak ada"></div>
                        <div class="col-md-4"><label class="form-label">Stok</label><input type="number" class="form-control" name="stock" min="0" value="0"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="bg-white border rounded-3 p-4 mb-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Gambar Produk</h6>
                    <div class="text-center mb-3">
                        <img id="imagePreview" src="<?= APP_URL ?>/assets/images/no-product.png" style="width:100%;height:200px;object-fit:cover;border-radius:8px;background:var(--blush);display:none" alt="">
                        <div id="uploadPlaceholder" style="height:200px;background:var(--cream);border:2px dashed var(--border);border-radius:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--text-muted);cursor:pointer" onclick="document.getElementById('productImage').click()">
                            <i class="bi bi-cloud-upload" style="font-size:2rem;margin-bottom:0.5rem"></i>
                            <span style="font-size:0.85rem">Klik untuk upload gambar</span>
                            <span style="font-size:0.75rem">JPG, PNG, WebP (maks. 2MB)</span>
                        </div>
                    </div>
                    <input type="file" name="image" id="productImage" class="d-none" accept="image/*" onchange="previewImg(this)">
                    <button type="button" class="btn btn-outline-secondary w-100 btn-sm" onclick="document.getElementById('productImage').click()">Pilih Gambar</button>
                </div>

                <div class="bg-white border rounded-3 p-4 mb-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Pengaturan</h6>
                    <div class="mb-3"><label class="form-label">Kategori</label>
                        <select class="form-select" name="category_id">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_featured" id="featured" checked><label class="form-check-label" for="featured">Produk Unggulan</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_new" id="is_new" checked><label class="form-check-label" for="is_new">Produk Baru</label></div>
                </div>

                <button type="submit" class="btn w-100" style="background:var(--primary);color:var(--accent-light);padding:0.85rem;font-weight:600">
                    <i class="bi bi-plus-circle me-2"></i>Simpan Produk
                </button>
            </div>
        </div>
    </form>
</div>
<script>
function previewImg(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('imagePreview').src = e.target.result;
            document.getElementById('imagePreview').style.display = 'block';
            document.getElementById('uploadPlaceholder').style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
<?php include 'admin-footer.php'; ?>
