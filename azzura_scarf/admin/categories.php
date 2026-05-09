<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Kategori';

// Pastikan kolom image ada
try { $db->query("SELECT image FROM categories LIMIT 1"); }
catch (Exception $e) { $db->exec("ALTER TABLE categories ADD COLUMN image VARCHAR(255) DEFAULT NULL"); }

$catUploadDir = UPLOAD_DIR . 'categories/';
$catUploadUrl = UPLOAD_URL . 'categories/';
if (!is_dir($catUploadDir)) mkdir($catUploadDir, 0755, true);

// HAPUS
if (isset($_GET['delete'])) {
    $stmt = $db->prepare("SELECT image FROM categories WHERE id=?");
    $stmt->execute([(int)$_GET['delete']]);
    $row = $stmt->fetch();
    if ($row && $row['image'] && file_exists($catUploadDir . $row['image'])) unlink($catUploadDir . $row['image']);
    $db->prepare("DELETE FROM categories WHERE id=?")->execute([(int)$_GET['delete']]);
    flashMessage('success','Kategori berhasil dihapus.');
    redirect('/admin/categories.php');
}

// SIMPAN / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catId  = (int)($_POST['cat_id'] ?? 0);
    $name   = sanitize($_POST['name'] ?? '');
    $slug   = slugify($_POST['slug'] ?? $name);
    $desc   = sanitize($_POST['description'] ?? '');
    $curImg = sanitize($_POST['current_image'] ?? '');
    $image  = $curImg;

    // Upload gambar baru
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if (!in_array($ext, $allowed)) {
            flashMessage('danger','Format tidak didukung. Gunakan JPG, PNG, atau WebP.');
            redirect('/admin/categories.php'.($catId?'?edit='.$catId:''));
        } elseif ($_FILES['image']['size'] > 3*1024*1024) {
            flashMessage('danger','Ukuran gambar maksimal 3 MB.');
            redirect('/admin/categories.php'.($catId?'?edit='.$catId:''));
        } else {
            if ($curImg && file_exists($catUploadDir.$curImg)) unlink($catUploadDir.$curImg);
            $filename = 'cat_'.uniqid().'.'.$ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $catUploadDir.$filename);
            $image = $filename;
        }
    }

    // Hapus gambar saja
    if (($_POST['remove_image'] ?? '0') === '1') {
        if ($curImg && file_exists($catUploadDir.$curImg)) unlink($catUploadDir.$curImg);
        $image = '';
    }

    if (!$name) { flashMessage('danger','Nama kategori wajib diisi.'); redirect('/admin/categories.php'); }

    if ($catId) {
        $db->prepare("UPDATE categories SET name=?,slug=?,description=?,image=? WHERE id=?")
           ->execute([$name,$slug,$desc,$image,$catId]);
        flashMessage('success','Kategori berhasil diperbarui!');
    } else {
        $db->prepare("INSERT INTO categories (name,slug,description,image) VALUES (?,?,?,?)")
           ->execute([$name,$slug,$desc,$image]);
        flashMessage('success','Kategori berhasil ditambahkan!');
    }
    redirect('/admin/categories.php');
}

// LOAD EDIT
$editCat = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editCat = $stmt->fetch();
}

$categories = $db->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c LEFT JOIN products p ON p.category_id=c.id
    GROUP BY c.id ORDER BY c.name
")->fetchAll();

include 'admin-header.php';
?>
<style>
.cat-upload-zone{border:2px dashed var(--border);border-radius:12px;padding:1.25rem;text-align:center;cursor:pointer;transition:.3s;background:var(--cream);position:relative;}
.cat-upload-zone:hover,.cat-upload-zone.dragover{border-color:var(--primary);background:var(--blush);}
.cat-upload-zone input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
.cat-img-preview{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:10px;border:2px solid var(--border);display:block;}
.cat-img-placeholder{width:100%;aspect-ratio:4/3;background:linear-gradient(135deg,var(--blush),var(--cream));border-radius:10px;border:2px dashed var(--border);display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--text-muted);cursor:pointer;transition:.3s;}
.cat-img-placeholder:hover{border-color:var(--primary);background:var(--blush);}
.cat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:1rem;}
.cat-card{border:1.5px solid var(--border);border-radius:14px;overflow:hidden;background:#fff;transition:.3s;position:relative;}
.cat-card:hover{box-shadow:var(--shadow-hover);border-color:var(--primary);transform:translateY(-3px);}
.cat-card-img{width:100%;aspect-ratio:4/3;object-fit:cover;display:block;}
.cat-card-no-img{width:100%;aspect-ratio:4/3;background:linear-gradient(135deg,var(--blush),var(--cream));display:flex;align-items:center;justify-content:center;font-size:2.5rem;color:var(--border);}
.cat-card-body{padding:.85rem 1rem;}
.cat-card-badge{position:absolute;top:.6rem;right:.6rem;background:rgba(255,255,255,.92);backdrop-filter:blur(6px);border-radius:20px;padding:2px 10px;font-size:.72rem;font-weight:700;color:var(--primary);border:1px solid var(--border);}
.cat-card-actions{display:flex;gap:.4rem;padding:0 1rem .85rem;}
html.nexus-dark .cat-card{background:#131F2E;border-color:#1E3448;}
html.nexus-dark .cat-card:hover{border-color:#00C9A7;}
html.nexus-dark .cat-card-badge{background:rgba(13,21,32,.92);color:#00C9A7;border-color:#1E3448;}
html.nexus-dark .cat-card-no-img{background:linear-gradient(135deg,#111827,#0D1520);}
html.nexus-dark .cat-upload-zone{background:#0D1520;border-color:#1E3448;}
html.nexus-dark .cat-img-placeholder{background:linear-gradient(135deg,#111827,#0D1520);border-color:#1E3448;}
html.nexus-dark .cat-img-placeholder:hover{border-color:#00C9A7;}
</style>

<div class="p-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">
                <i class="bi bi-grid me-2"></i>Manajemen Kategori
            </h4>
            <p class="text-muted small mb-0"><?= count($categories) ?> kategori terdaftar</p>
        </div>
        <button class="btn px-4" style="background:var(--primary);color:#fff;font-weight:600" onclick="toggleForm()">
            <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
        </button>
    </div>

    <!-- FORM ADD / EDIT -->
    <div id="catFormWrap" class="bg-white border rounded-3 p-4 mb-4"
         style="display:<?= $editCat ? 'block' : 'none' ?>">
        <h6 class="mb-4 fw-semibold" style="color:var(--primary);font-family:'Cormorant Garamond',serif;font-size:1.2rem">
            <?= $editCat ? '✏️ Edit Kategori: '.htmlspecialchars($editCat['name']) : '➕ Tambah Kategori Baru' ?>
        </h6>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="cat_id"        value="<?= (int)($editCat['id'] ?? 0) ?>">
            <input type="hidden" name="current_image" value="<?= htmlspecialchars($editCat['image'] ?? '') ?>">
            <input type="hidden" name="remove_image"  value="0" id="removeImageFlag">

            <div class="row g-4">
                <!-- KIRI: Upload foto -->
                <div class="col-lg-4">
                    <label class="form-label fw-semibold d-block mb-2">Foto Kategori</label>
                    <div style="position:relative;margin-bottom:.75rem">
                        <?php if (!empty($editCat['image'])): ?>
                            <img id="catImgPreview" src="<?= $catUploadUrl.$editCat['image'] ?>" class="cat-img-preview" alt="">
                            <div id="catImgPlaceholder" class="cat-img-placeholder" onclick="document.getElementById('catImageInput').click()" style="display:none"></div>
                        <?php else: ?>
                            <div id="catImgPlaceholder" class="cat-img-placeholder" onclick="document.getElementById('catImageInput').click()">
                                <i class="bi bi-image" style="font-size:2.5rem;margin-bottom:.5rem"></i>
                                <span style="font-size:.82rem;font-weight:600">Klik untuk upload foto</span>
                                <span style="font-size:.72rem">JPG · PNG · WebP</span>
                            </div>
                            <img id="catImgPreview" src="" class="cat-img-preview" style="display:none" alt="">
                        <?php endif; ?>
                        <button type="button" id="removeImgBtn" onclick="removeImage()"
                                style="position:absolute;top:.5rem;left:.5rem;background:rgba(220,53,69,.9);color:#fff;border:none;border-radius:50%;width:28px;height:28px;font-size:.75rem;cursor:pointer;display:<?= !empty($editCat['image'])?'flex':'none' ?>;align-items:center;justify-content:center" title="Hapus foto">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="cat-upload-zone" id="uploadZone"
                         ondragover="event.preventDefault();this.classList.add('dragover')"
                         ondragleave="this.classList.remove('dragover')"
                         ondrop="handleDrop(event)">
                        <input type="file" name="image" id="catImageInput" accept="image/jpeg,image/png,image/webp,image/gif" onchange="handleFileSelect(this)">
                        <i class="bi bi-cloud-arrow-up" style="font-size:1.5rem;color:var(--primary);display:block;margin-bottom:.3rem"></i>
                        <div style="font-size:.82rem;font-weight:600" id="uploadLabel">Klik atau drag gambar ke sini</div>
                        <div style="font-size:.72rem;color:var(--text-muted)">JPG, PNG, WebP · Maks 3MB · Rekomendasi 800×600px</div>
                    </div>
                    <?php if (!empty($editCat['image'])): ?>
                    <div class="mt-2 p-2 rounded" style="background:var(--blush);font-size:.74rem;color:var(--text-muted)">
                        <i class="bi bi-image me-1"></i>Foto saat ini: <strong><?= htmlspecialchars($editCat['image']) ?></strong>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- KANAN: Isian -->
                <div class="col-lg-8">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required
                                   placeholder="cth: Pashmina, Hijab Segiempat, Bergo..."
                                   value="<?= htmlspecialchars($editCat['name'] ?? '') ?>"
                                   oninput="autoSlug(this.value)">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Slug <small class="text-muted fw-normal">(otomatis dari nama)</small></label>
                            <div class="input-group">
                                <span class="input-group-text" style="font-size:.8rem;color:var(--text-muted)">/kategori/</span>
                                <input type="text" class="form-control" name="slug" id="slugInput"
                                       value="<?= htmlspecialchars($editCat['slug'] ?? '') ?>" placeholder="pashmina">
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Deskripsi</label>
                            <textarea class="form-control" name="description" rows="4"
                                      placeholder="Deskripsi singkat kategori..."><?= htmlspecialchars($editCat['description'] ?? '') ?></textarea>
                        </div>
                        <!-- Mini preview -->
                        <div class="col-12">
                            <label class="form-label fw-semibold">Preview</label>
                            <div style="display:inline-flex;align-items:center;gap:.75rem;background:var(--blush);border:1px solid var(--border);border-radius:12px;padding:.75rem 1rem;min-width:230px">
                                <div id="miniPreviewImg" style="width:48px;height:48px;border-radius:8px;overflow:hidden;background:var(--cream);flex-shrink:0;display:flex;align-items:center;justify-content:center">
                                    <?php if (!empty($editCat['image'])): ?>
                                    <img src="<?= $catUploadUrl.$editCat['image'] ?>" style="width:100%;height:100%;object-fit:cover">
                                    <?php else: ?>
                                    <i class="bi bi-grid" style="color:var(--border);font-size:1.2rem"></i>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="fw-semibold" id="miniPreviewName" style="color:var(--primary);font-size:.9rem">
                                        <?= htmlspecialchars($editCat['name'] ?? 'Nama Kategori') ?>
                                    </div>
                                    <div class="text-muted" style="font-size:.75rem">Kategori produk</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex gap-2 flex-wrap">
                <button type="submit" class="btn px-5 py-2" style="background:var(--primary);color:#fff;font-weight:600">
                    <i class="bi bi-check2-circle me-2"></i><?= $editCat ? 'Perbarui Kategori' : 'Simpan Kategori' ?>
                </button>
                <a href="<?= APP_URL ?>/admin/categories.php" class="btn btn-outline-secondary px-4">Batal</a>
            </div>
        </form>
    </div>

    <!-- CATEGORY GRID -->
    <?php if (empty($categories)): ?>
    <div class="text-center py-5 bg-white border rounded-3">
        <i class="bi bi-grid" style="font-size:3.5rem;color:var(--border);display:block;margin-bottom:1rem"></i>
        <p class="text-muted mb-3">Belum ada kategori.</p>
        <button class="btn" style="background:var(--primary);color:#fff" onclick="toggleForm()">
            <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
        </button>
    </div>
    <?php else: ?>
    <div class="cat-grid">
        <?php foreach ($categories as $cat): ?>
        <div class="cat-card">
            <div class="cat-card-badge"><?= $cat['product_count'] ?> produk</div>
            <?php if ($cat['image'] && file_exists($catUploadDir.$cat['image'])): ?>
                <img src="<?= $catUploadUrl.$cat['image'] ?>" class="cat-card-img" alt="<?= htmlspecialchars($cat['name']) ?>">
            <?php else: ?>
                <div class="cat-card-no-img"><i class="bi bi-grid-3x3-gap"></i></div>
            <?php endif; ?>
            <div class="cat-card-body">
                <div class="fw-bold mb-1" style="color:var(--primary);font-size:.95rem"><?= htmlspecialchars($cat['name']) ?></div>
                <div class="text-muted" style="font-size:.78rem;line-height:1.4">
                    <?php if ($cat['description']): ?>
                        <?= htmlspecialchars(mb_substr($cat['description'],0,65)) ?><?= mb_strlen($cat['description'])>65?'…':'' ?>
                    <?php else: ?><em>Tanpa deskripsi</em><?php endif; ?>
                </div>
                <div class="mt-1" style="font-size:.72rem;color:var(--text-muted)">
                    <i class="bi bi-link-45deg"></i> /<?= htmlspecialchars($cat['slug']) ?>
                </div>
            </div>
            <div class="cat-card-actions">
                <a href="?edit=<?= $cat['id'] ?>" class="btn btn-sm flex-fill"
                   style="background:var(--blush);color:var(--primary);font-weight:600;font-size:.8rem">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
                <a href="<?= APP_URL ?>/products.php?category=<?= $cat['id'] ?>" target="_blank"
                   class="btn btn-sm btn-outline-secondary" title="Lihat di toko" style="font-size:.8rem">
                    <i class="bi bi-eye"></i>
                </a>
                <a href="?delete=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-danger"
                   onclick="return confirmDelete('Hapus kategori \"<?= htmlspecialchars(addslashes($cat['name'])) ?>\"?')"
                   title="Hapus" style="font-size:.8rem">
                    <i class="bi bi-trash"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
        <!-- Shortcut tambah -->
        <div class="cat-card" style="cursor:pointer;border-style:dashed" onclick="toggleForm()">
            <div class="cat-card-no-img" style="color:var(--primary)">
                <i class="bi bi-plus-circle" style="font-size:2.2rem"></i>
            </div>
            <div class="cat-card-body text-center">
                <div class="fw-semibold" style="color:var(--primary)">Tambah Kategori</div>
                <div class="text-muted" style="font-size:.78rem">Klik untuk menambah</div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function toggleForm(){
    var w=document.getElementById('catFormWrap');
    w.style.display=w.style.display==='none'?'block':'none';
    if(w.style.display==='block') w.scrollIntoView({behavior:'smooth',block:'start'});
}
function autoSlug(val){
    var s=val.toLowerCase()
        .replace(/[àáâãäå]/g,'a').replace(/[èéêë]/g,'e').replace(/[ìíîï]/g,'i')
        .replace(/[òóôõö]/g,'o').replace(/[ùúûü]/g,'u')
        .replace(/[^a-z0-9\s-]/g,'').trim().replace(/\s+/g,'-').replace(/-+/g,'-');
    document.getElementById('slugInput').value=s;
    document.getElementById('miniPreviewName').textContent=val||'Nama Kategori';
}
function handleFileSelect(input){
    if(!input.files||!input.files[0]) return;
    if(input.files[0].size>3*1024*1024){alert('Ukuran maksimal 3 MB!');input.value='';return;}
    previewFile(input.files[0]);
}
function previewFile(file){
    var reader=new FileReader();
    reader.onload=function(e){
        var prev=document.getElementById('catImgPreview');
        var holder=document.getElementById('catImgPlaceholder');
        var mini=document.getElementById('miniPreviewImg');
        var btn=document.getElementById('removeImgBtn');
        var lbl=document.getElementById('uploadLabel');
        prev.src=e.target.result; prev.style.display='block';
        if(holder) holder.style.display='none';
        if(btn) btn.style.display='flex';
        mini.innerHTML='<img src="'+e.target.result+'" style="width:100%;height:100%;object-fit:cover">';
        lbl.textContent='✓ '+file.name;
        document.getElementById('removeImageFlag').value='0';
    };
    reader.readAsDataURL(file);
}
function handleDrop(e){
    e.preventDefault();
    document.getElementById('uploadZone').classList.remove('dragover');
    var file=e.dataTransfer.files[0];
    if(!file||!file.type.startsWith('image/')){alert('Pilih file gambar!');return;}
    var dt=new DataTransfer(); dt.items.add(file);
    var inp=document.getElementById('catImageInput'); inp.files=dt.files;
    previewFile(file);
}
function removeImage(){
    if(!confirm('Hapus foto kategori ini?')) return;
    var prev=document.getElementById('catImgPreview');
    var holder=document.getElementById('catImgPlaceholder');
    var btn=document.getElementById('removeImgBtn');
    var mini=document.getElementById('miniPreviewImg');
    var lbl=document.getElementById('uploadLabel');
    prev.src=''; prev.style.display='none';
    if(holder) holder.style.display='flex';
    if(btn) btn.style.display='none';
    mini.innerHTML='<i class="bi bi-grid" style="color:var(--border);font-size:1.2rem"></i>';
    lbl.textContent='Klik atau drag gambar ke sini';
    document.getElementById('catImageInput').value='';
    document.getElementById('removeImageFlag').value='1';
    document.querySelector('[name=current_image]').value='';
}
</script>
<?php include 'admin-footer.php'; ?>
