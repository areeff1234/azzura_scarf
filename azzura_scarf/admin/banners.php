<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Manajemen Banner';

// ── Schema migration: create table + add any missing columns ────────────────
// Step 1: Ensure table exists (bare minimum columns only)
$db->exec("CREATE TABLE IF NOT EXISTS banners (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(200) NOT NULL DEFAULT '',
    sort_order INT DEFAULT 0
)");

// Step 2: Fetch existing column names reliably via INFORMATION_SCHEMA
//         (avoids FETCH_COLUMN index ambiguity with SHOW COLUMNS)
$dbName   = $db->query("SELECT DATABASE()")->fetchColumn();
$colCheck = $db->query(
    "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = " . $db->quote($dbName) . "
       AND TABLE_NAME   = 'banners'"
)->fetchAll(PDO::FETCH_COLUMN, 0);   // column 0 = COLUMN_NAME

// Step 3: Add every column that might be missing — safe to call on every page load
$addCols = [
    'is_active'   => "ALTER TABLE banners ADD COLUMN is_active   TINYINT(1)    NOT NULL DEFAULT 1",
    'subtitle'    => "ALTER TABLE banners ADD COLUMN subtitle    VARCHAR(300)  NOT NULL DEFAULT ''",
    'button_text' => "ALTER TABLE banners ADD COLUMN button_text VARCHAR(100)  NOT NULL DEFAULT 'Lihat Koleksi'",
    'button_link' => "ALTER TABLE banners ADD COLUMN button_link VARCHAR(300)  NOT NULL DEFAULT ''",
    'image'       => "ALTER TABLE banners ADD COLUMN image       VARCHAR(255)  NOT NULL DEFAULT ''",
    'bg_color'    => "ALTER TABLE banners ADD COLUMN bg_color    VARCHAR(200)  NOT NULL DEFAULT 'linear-gradient(135deg,#1E2D26,#5C8A72)'",
    'badge_text'  => "ALTER TABLE banners ADD COLUMN badge_text  VARCHAR(100)  NOT NULL DEFAULT ''",
    'created_at'  => "ALTER TABLE banners ADD COLUMN created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP",
];
foreach ($addCols as $col => $sql) {
    if (!in_array($col, $colCheck)) {
        try { $db->exec($sql); } catch (Exception $e) { /* already exists – ignore */ }
    }
}

// Ensure upload/banners dir exists
$bannerDir = __DIR__ . '/../uploads/banners/';
if (!is_dir($bannerDir)) mkdir($bannerDir, 0755, true);

// Handle delete
if (isset($_GET['delete'])) {
    $row = $db->prepare("SELECT image FROM banners WHERE id=?");
    $row->execute([(int)$_GET['delete']]);
    $b = $row->fetch();
    if ($b && $b['image'] && file_exists($bannerDir . $b['image'])) unlink($bannerDir . $b['image']);
    $db->prepare("DELETE FROM banners WHERE id=?")->execute([(int)$_GET['delete']]);
    flashMessage('success','Banner berhasil dihapus.');
    redirect('/admin/banners.php');
}

// Handle toggle active
if (isset($_GET['toggle'])) {
    $db->prepare("UPDATE banners SET is_active = 1 - is_active WHERE id=?")->execute([(int)$_GET['toggle']]);
    redirect('/admin/banners.php');
}

// FIX: Use trim() only (no strip_tags/htmlspecialchars) for DB storage — escape at output
$formErrors = [];
$formData   = null;   // holds repopulate data on validation error

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id         = (int)($_POST['id'] ?? 0);
    // FIX: trim only, no sanitize() — strip_tags would corrupt CSS gradients & special chars
    $title      = trim($_POST['title'] ?? '');
    $subtitle   = trim($_POST['subtitle'] ?? '');
    $btn_text   = trim($_POST['button_text'] ?? 'Lihat Koleksi');
    $btn_link   = trim($_POST['button_link'] ?? '');
    $badge      = trim($_POST['badge_text'] ?? '');
    $bg_color   = trim($_POST['bg_color'] ?? 'linear-gradient(135deg,#3B283B,#85A290)');
    $sort       = (int)($_POST['sort_order'] ?? 0);
    $is_active  = isset($_POST['is_active']) ? 1 : 0;
    $image      = trim($_POST['current_image'] ?? '');

    // Handle image upload
    if (!empty($_FILES['image']['name'])) {
        // FIX: Check upload errors first
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            flashMessage('danger','Upload gambar gagal. Coba lagi.');
            redirect('/admin/banners.php' . ($id > 0 ? "?edit=$id" : ''));
        }
        // FIX: Enforce 3MB file size limit
        if ($_FILES['image']['size'] > 3 * 1024 * 1024) {
            flashMessage('danger','Ukuran gambar melebihi 3MB. Gunakan gambar yang lebih kecil.');
            redirect('/admin/banners.php' . ($id > 0 ? "?edit=$id" : ''));
        }
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if (in_array($ext, $allowed)) {
            // Delete old image if editing
            if ($image && file_exists($bannerDir . $image)) unlink($bannerDir . $image);
            $filename = 'banner_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $bannerDir . $filename);
            $image = $filename;
        } else {
            flashMessage('danger','Format gambar tidak didukung. Gunakan JPG, PNG, atau WebP.');
            redirect('/admin/banners.php' . ($id > 0 ? "?edit=$id" : ''));
        }
    }

    if ($title !== '') {
        if ($id > 0) {
            $db->prepare("UPDATE banners SET title=?,subtitle=?,button_text=?,button_link=?,badge_text=?,bg_color=?,image=?,sort_order=?,is_active=? WHERE id=?")
               ->execute([$title,$subtitle,$btn_text,$btn_link,$badge,$bg_color,$image,$sort,$is_active,$id]);
            flashMessage('success','Banner berhasil diperbarui!');
        } else {
            $db->prepare("INSERT INTO banners (title,subtitle,button_text,button_link,badge_text,bg_color,image,sort_order,is_active) VALUES (?,?,?,?,?,?,?,?,?)")
               ->execute([$title,$subtitle,$btn_text,$btn_link,$badge,$bg_color,$image,$sort,$is_active]);
            flashMessage('success','Banner berhasil ditambahkan!');
        }
        redirect('/admin/banners.php');
    } else {
        flashMessage('danger','Judul banner wajib diisi.');
        // FIX: Repopulate form data so user doesn't lose their input
        $formData = compact('id','title','subtitle','btn_text','btn_link','badge','bg_color','sort','is_active','image');
    }
}

// Load edit data
$editBanner = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM banners WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editBanner = $stmt->fetch();
}

// FIX: If form repopulate from POST error, map it into $editBanner-like structure
if ($formData && !$editBanner) {
    $editBanner = [
        'id'          => $formData['id'],
        'title'       => $formData['title'],
        'subtitle'    => $formData['subtitle'],
        'button_text' => $formData['btn_text'],
        'button_link' => $formData['btn_link'],
        'badge_text'  => $formData['badge'],
        'bg_color'    => $formData['bg_color'],
        'sort_order'  => $formData['sort'],
        'is_active'   => $formData['is_active'],
        'image'       => $formData['image'],
        '_isError'    => true,  // flag: not a real DB record
    ];
}

$banners = $db->query("SELECT * FROM banners ORDER BY sort_order ASC, id DESC")->fetchAll();
$bannerUploadUrl = APP_URL . '/uploads/banners/';

include 'admin-header.php';
?>

<div class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Manajemen Banner</h4>
            <p class="text-muted small mb-0">Kelola banner slider di halaman utama</p>
        </div>
        <button class="btn" style="background:var(--primary);color:#fff" onclick="showAddForm()">
            <i class="bi bi-plus-lg me-2"></i>Tambah Banner
        </button>
    </div>

    <!-- Form Add/Edit -->
    <div id="bannerForm" style="display:<?= $editBanner ? 'block' : 'none' ?>" class="bg-white border rounded-3 p-4 mb-4">
        <h6 id="bannerFormTitle" style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">
            <?= ($editBanner && empty($editBanner['_isError']) && ($editBanner['id'] ?? 0) > 0) ? 'Edit Banner' : 'Tambah Banner Baru' ?>
        </h6>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $editBanner['id'] ?? 0 ?>">
            <input type="hidden" name="current_image" value="<?= htmlspecialchars($editBanner['image'] ?? '') ?>">

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Judul Banner *</label>
                            <input type="text" class="form-control" name="title" required placeholder="cth: Tampil Anggun dengan Azzura Scarf" value="<?= htmlspecialchars($editBanner['title'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Subtitle / Deskripsi</label>
                            <textarea class="form-control" name="subtitle" rows="2" placeholder="Deskripsi singkat banner..."><?= htmlspecialchars($editBanner['subtitle'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Badge Teks</label>
                            <input type="text" class="form-control" name="badge_text" placeholder="cth: ✦ Koleksi 2025" value="<?= htmlspecialchars($editBanner['badge_text'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Teks Tombol</label>
                            <input type="text" class="form-control" name="button_text" placeholder="cth: Belanja Sekarang" value="<?= htmlspecialchars($editBanner['button_text'] ?? 'Lihat Koleksi') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Link Tombol</label>
                            <input type="text" class="form-control" name="button_link" placeholder="cth: /products.php" value="<?= htmlspecialchars($editBanner['button_link'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Background (CSS gradient/warna)</label>
                            <input type="text" class="form-control" name="bg_color" placeholder="linear-gradient(135deg,#3B283B,#85A290)" value="<?= htmlspecialchars($editBanner['bg_color'] ?? 'linear-gradient(135deg,#3B283B,#85A290)') ?>">
                            <small class="text-muted">Atau kode hex: #583A3D</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Urutan</label>
                            <input type="number" class="form-control" name="sort_order" min="0" value="<?= $editBanner['sort_order'] ?? 0 ?>">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= ($editBanner['is_active'] ?? 1) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_active">Banner Aktif</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <label class="form-label fw-semibold">Gambar Banner</label>
                    <div class="mb-2">
                        <div id="bannerImgPreviewWrap" style="height:160px;background:var(--cream);border:2px dashed var(--border);border-radius:8px;overflow:hidden;cursor:pointer;display:flex;align-items:center;justify-content:center;" onclick="document.getElementById('bannerImage').click()">
                            <?php if (!empty($editBanner['image'])): ?>
                            <img id="bannerImgPreview" src="<?= $bannerUploadUrl . htmlspecialchars($editBanner['image']) ?>" style="width:100%;height:100%;object-fit:cover">
                            <?php else: ?>
                            <div id="bannerImgPlaceholder" class="text-center text-muted">
                                <i class="bi bi-image" style="font-size:2rem"></i>
                                <div style="font-size:0.8rem">Klik untuk upload gambar</div>
                                <div style="font-size:0.72rem">Rekomendasi: 1200×500px</div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <input type="file" name="image" id="bannerImage" class="d-none" accept="image/*" onchange="prevBanner(this)">
                    <button type="button" class="btn btn-outline-secondary w-100 btn-sm" onclick="document.getElementById('bannerImage').click()">
                        <i class="bi bi-cloud-upload me-1"></i>Pilih Gambar
                    </button>
                    <small class="text-muted d-block mt-1">JPG, PNG, WebP — maks 3MB</small>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn px-4" style="background:var(--primary);color:#fff;font-weight:600">
                    <i class="bi bi-check-circle me-2"></i>Simpan Banner
                </button>
                <button type="button" class="btn btn-outline-secondary" onclick="hideForm()">Batal</button>
            </div>
        </form>
    </div>

    <!-- Banner List -->
    <div class="bg-white border rounded-3">
        <?php if (empty($banners)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-image" style="font-size:3rem;display:block;margin-bottom:1rem;opacity:0.3"></i>
            <p>Belum ada banner. Tambahkan banner pertama!</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:0.88rem">
                <thead style="background:var(--cream)">
                    <tr>
                        <th class="py-3 px-4 border-0">Preview</th>
                        <th class="py-3 px-4 border-0">Judul</th>
                        <th class="py-3 px-4 border-0">Status</th>
                        <th class="py-3 px-4 border-0">Urutan</th>
                        <th class="py-3 px-4 border-0">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($banners as $b): ?>
                <tr style="border-top:1px solid var(--border)">
                    <td class="py-3 px-4">
                        <div style="width:120px;height:65px;border-radius:6px;overflow:hidden;background:<?= htmlspecialchars($b['bg_color']) ?>">
                            <?php if ($b['image']): ?>
                            <img src="<?= $bannerUploadUrl . htmlspecialchars($b['image']) ?>" style="width:100%;height:100%;object-fit:cover" alt="">
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-3 px-4">
                        <!-- FIX: use htmlspecialchars for output, not sanitize() which double-encodes -->
                        <div class="fw-semibold" style="color:var(--primary)"><?= htmlspecialchars($b['title']) ?></div>
                        <div class="text-muted" style="font-size:0.78rem"><?= htmlspecialchars(mb_substr($b['subtitle'],0,60)) ?><?= mb_strlen($b['subtitle'])>60?'...':'' ?></div>
                        <?php if ($b['badge_text']): ?>
                        <span style="font-size:0.7rem;background:var(--blush);color:var(--primary);padding:2px 8px;border-radius:20px"><?= htmlspecialchars($b['badge_text']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 px-4">
                        <a href="?toggle=<?= $b['id'] ?>" class="badge text-decoration-none" style="background:<?= $b['is_active']?'#d1e7dd':'#f8d7da' ?>;color:<?= $b['is_active']?'#0a3622':'#842029' ?>">
                            <?= $b['is_active'] ? '● Aktif' : '○ Nonaktif' ?>
                        </a>
                    </td>
                    <td class="py-3 px-4 text-muted"><?= (int)$b['sort_order'] ?></td>
                    <td class="py-3 px-4">
                        <div class="d-flex gap-1">
                            <a href="?edit=<?= $b['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <a href="?delete=<?= $b['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus banner ini?')">Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// FIX: showAddForm resets form to blank "Tambah" state
function showAddForm() {
    const form = document.getElementById('bannerForm');
    const titleEl = document.getElementById('bannerFormTitle');

    // Reset hidden fields
    form.querySelector('[name="id"]').value = '0';
    form.querySelector('[name="current_image"]').value = '';

    // Reset all text inputs and textareas
    form.querySelectorAll('input[type="text"], input[type="number"], textarea').forEach(el => {
        if (el.name === 'sort_order') el.value = '0';
        else if (el.name === 'button_text') el.value = 'Lihat Koleksi';
        else if (el.name === 'bg_color') el.value = 'linear-gradient(135deg,#3B283B,#85A290)';
        else el.value = '';
    });
    form.querySelector('[name="is_active"]').checked = true;

    // Reset image preview
    const wrap = document.getElementById('bannerImgPreviewWrap');
    wrap.innerHTML = '<div id="bannerImgPlaceholder" class="text-center text-muted"><i class="bi bi-image" style="font-size:2rem"></i><div style="font-size:0.8rem">Klik untuk upload gambar</div><div style="font-size:0.72rem">Rekomendasi: 1200×500px</div></div>';

    // Reset file input
    const fileInput = document.getElementById('bannerImage');
    fileInput.value = '';

    // Update title
    titleEl.textContent = 'Tambah Banner Baru';

    form.style.display = 'block';
    form.scrollIntoView({behavior:'smooth'});
}

function hideForm() { document.getElementById('bannerForm').style.display = 'none'; }

function prevBanner(input) {
    if (input.files && input.files[0]) {
        // FIX: Client-side file size check (3MB) before upload
        if (input.files[0].size > 3 * 1024 * 1024) {
            alert('Ukuran gambar melebihi 3MB. Pilih gambar yang lebih kecil.');
            input.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = e => {
            const wrap = document.getElementById('bannerImgPreviewWrap');
            wrap.innerHTML = '<img id="bannerImgPreview" src="'+e.target.result+'" style="width:100%;height:100%;object-fit:cover">';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include 'admin-footer.php'; ?>
