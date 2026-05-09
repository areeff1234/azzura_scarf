<?php
require_once 'includes/config.php';
if (!isLoggedIn()) {
    flashMessage('info', 'Silakan login untuk mengakses halaman profil.');
    redirect('/login.php');
}
$db   = getDB();
$user = getCurrentUser();
$pageTitle  = 'Profil Saya';
$activeTab  = sanitize($_GET['tab'] ?? 'profile');

// ── Auto-migration: tambah kolom baru jika belum ada ──────────────────────────
try { $db->query("SELECT avatar FROM users LIMIT 1"); }
catch (Exception $e) {
    $db->exec("ALTER TABLE users
        ADD COLUMN avatar VARCHAR(255) DEFAULT NULL,
        ADD COLUMN gender ENUM('female','male','prefer_not') DEFAULT NULL,
        ADD COLUMN birth_date DATE DEFAULT NULL,
        ADD COLUMN bio TEXT DEFAULT NULL,
        ADD COLUMN newsletter TINYINT(1) DEFAULT 1,
        ADD COLUMN lang ENUM('id','en') DEFAULT 'id',
        ADD COLUMN notif_order TINYINT(1) DEFAULT 1,
        ADD COLUMN notif_promo TINYINT(1) DEFAULT 1");
}

// ── Handle POST ────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Update profil + avatar
    if ($action === 'update_profile') {
        $name     = sanitize($_POST['name'] ?? '');
        $phone    = sanitize($_POST['phone'] ?? '');
        $gender   = sanitize($_POST['gender'] ?? '');
        $birth    = sanitize($_POST['birth_date'] ?? '');
        $bio      = sanitize($_POST['bio'] ?? '');
        $address  = sanitize($_POST['address'] ?? '');
        $city     = sanitize($_POST['city'] ?? '');
        $province = sanitize($_POST['province'] ?? '');
        $postal   = sanitize($_POST['postal_code'] ?? '');
        $avatarFile = $user['avatar'] ?? null;

        if (!empty($_FILES['avatar']['name'])) {
            $file    = $_FILES['avatar'];
            $allowed = ['image/jpeg','image/png','image/webp'];
            if (!in_array($file['type'], $allowed)) {
                flashMessage('danger','Format foto tidak didukung. Gunakan JPG, PNG, atau WebP.');
                redirect('/account.php');
            } elseif ($file['size'] > 3 * 1024 * 1024) {
                flashMessage('danger','Ukuran foto maksimal 3MB.');
                redirect('/account.php');
            } else {
                $avatarDir = UPLOAD_DIR . 'avatars/';
                if (!is_dir($avatarDir)) mkdir($avatarDir, 0755, true);
                if ($user['avatar'] && file_exists($avatarDir . $user['avatar'])) unlink($avatarDir . $user['avatar']);
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $avatarFile = 'user_' . $_SESSION['user_id'] . '_' . time() . '.' . strtolower($ext);
                move_uploaded_file($file['tmp_name'], $avatarDir . $avatarFile);
            }
        }

        $db->prepare("UPDATE users SET name=?,phone=?,gender=?,birth_date=?,bio=?,address=?,city=?,province=?,postal_code=?,avatar=? WHERE id=?")
           ->execute([$name, $phone, $gender ?: null, $birth ?: null, $bio, $address, $city, $province, $postal, $avatarFile, $_SESSION['user_id']]);
        $_SESSION['user_name'] = $name;
        flashMessage('success','Profil berhasil diperbarui! ✨');
        redirect('/account.php?tab=' . $activeTab);
    }

    // 2. Hapus avatar
    if ($action === 'remove_avatar') {
        if ($user['avatar']) {
            $p = UPLOAD_DIR . 'avatars/' . $user['avatar'];
            if (file_exists($p)) unlink($p);
            $db->prepare("UPDATE users SET avatar=NULL WHERE id=?")->execute([$_SESSION['user_id']]);
        }
        flashMessage('success','Foto profil berhasil dihapus.');
        redirect('/account.php?tab=profile');
    }

    // 3. Ubah password
    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $user['password'])) {
            flashMessage('danger','Password lama tidak sesuai.');
        } elseif (strlen($new) < 6) {
            flashMessage('danger','Password baru minimal 6 karakter.');
        } elseif ($new !== $confirm) {
            flashMessage('danger','Konfirmasi password tidak cocok.');
        } else {
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            flashMessage('success','Password berhasil diubah! 🔐');
        }
        redirect('/account.php?tab=security');
    }

    // 4. Simpan pengaturan
    if ($action === 'save_settings') {
        $lang        = in_array($_POST['lang'] ?? '', ['id','en']) ? $_POST['lang'] : 'id';
        $newsletter  = isset($_POST['newsletter'])  ? 1 : 0;
        $notif_order = isset($_POST['notif_order']) ? 1 : 0;
        $notif_promo = isset($_POST['notif_promo']) ? 1 : 0;
        $db->prepare("UPDATE users SET lang=?,newsletter=?,notif_order=?,notif_promo=? WHERE id=?")
           ->execute([$lang, $newsletter, $notif_order, $notif_promo, $_SESSION['user_id']]);
        $_SESSION['lang'] = $lang;
        flashMessage('success','Pengaturan berhasil disimpan! ⚙️');
        redirect('/account.php?tab=settings');
    }

    // 5. Hapus akun
    if ($action === 'delete_account') {
        $confirmPass = $_POST['confirm_delete_password'] ?? '';
        if (!password_verify($confirmPass, $user['password'])) {
            flashMessage('danger','Password salah. Penghapusan akun dibatalkan.');
            redirect('/account.php?tab=security');
        }
        if ($user['avatar']) { $p = UPLOAD_DIR.'avatars/'.$user['avatar']; if(file_exists($p)) unlink($p); }
        $db->prepare("DELETE FROM users WHERE id=?")->execute([$_SESSION['user_id']]);
        session_destroy();
        header("Location: " . APP_URL);
        exit;
    }
}

// Refresh data setelah save
$user      = getCurrentUser();
$avatarUrl = getUserAvatar($user['avatar'] ?? null, $user['name']);
$initials  = getUserInitials($user['name']);

// Statistik pesanan
$st = $db->prepare("SELECT COUNT(*) as total, COALESCE(SUM(total),0) as spent,
    SUM(CASE WHEN order_status='pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN order_status='delivered' THEN 1 ELSE 0 END) as delivered
    FROM orders WHERE user_id=?");
$st->execute([$_SESSION['user_id']]);
$stats = $st->fetch();

include 'includes/header.php';
?>
<meta name="app-url" content="<?= APP_URL ?>">
<style>
.profile-tabs .nav-link{color:var(--text-muted);border:none;border-bottom:2px solid transparent;padding:.75rem 1.1rem;font-size:.88rem;font-weight:500;border-radius:0;background:none;transition:all .2s}
.profile-tabs .nav-link.active{color:var(--primary);border-bottom-color:var(--primary);background:none}
.profile-tabs .nav-link:hover:not(.active){color:var(--primary);background:var(--blush)}
.avatar-wrap{position:relative;display:inline-block;cursor:pointer}
.avatar-wrap .av-overlay{position:absolute;inset:0;border-radius:50%;background:rgba(196,99,122,.72);display:flex;flex-direction:column;align-items:center;justify-content:center;opacity:0;transition:opacity .25s;color:white;font-size:.72rem;gap:3px}
.avatar-wrap:hover .av-overlay{opacity:1}
.setting-row{display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid var(--border)}
.setting-row:last-child{border-bottom:none}
.form-switch .form-check-input:checked{background-color:var(--primary);border-color:var(--primary)}
.stat-pill{text-align:center;padding:14px 10px;border-radius:12px;background:var(--cream);border:1px solid var(--border)}
.stat-pill .num{font-family:'Cormorant Garamond',serif;font-size:1.5rem;color:var(--primary);font-weight:700;line-height:1}
.stat-pill .lbl{font-size:.72rem;color:var(--text-muted);margin-top:3px}
.sidebar-link{display:flex;align-items:center;gap:9px;padding:9px 10px;border-radius:8px;text-decoration:none;font-size:.88rem;color:var(--text-muted);transition:all .2s;border-left:3px solid transparent}
.sidebar-link:hover{background:var(--cream);color:var(--primary)}
.sidebar-link.active{background:var(--blush);color:var(--primary);border-left-color:var(--primary);font-weight:600}
</style>

<div class="bg-white border-bottom py-3">
    <div class="container">
        <h1 style="font-family:'Cormorant Garamond',serif;font-size:1.7rem;color:var(--primary);margin:0">
            <i class="bi bi-person-circle me-2"></i>Akun Saya
        </h1>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">

        <!-- ═══ SIDEBAR ═══ -->
        <div class="col-lg-3">

            <!-- Avatar Card -->
            <div class="bg-white border rounded-3 p-4 text-center mb-3" style="border-color:var(--border)!important">
                <!-- Quick upload form (sidebar) -->
                <form method="POST" enctype="multipart/form-data" id="sidebarAvatarForm">
                    <input type="hidden" name="action" value="update_profile">
                    <input type="hidden" name="name"       value="<?= sanitize($user['name']) ?>">
                    <input type="hidden" name="phone"      value="<?= sanitize($user['phone'] ?? '') ?>">
                    <input type="hidden" name="gender"     value="<?= sanitize($user['gender'] ?? '') ?>">
                    <input type="hidden" name="birth_date" value="<?= sanitize($user['birth_date'] ?? '') ?>">
                    <input type="hidden" name="bio"        value="<?= sanitize($user['bio'] ?? '') ?>">
                    <input type="hidden" name="address"    value="<?= sanitize($user['address'] ?? '') ?>">
                    <input type="hidden" name="city"       value="<?= sanitize($user['city'] ?? '') ?>">
                    <input type="hidden" name="province"   value="<?= sanitize($user['province'] ?? '') ?>">
                    <input type="hidden" name="postal_code" value="<?= sanitize($user['postal_code'] ?? '') ?>">
                    <input type="file" name="avatar" id="sidebarAvatarInput" accept="image/jpeg,image/png,image/webp"
                           style="display:none" onchange="document.getElementById('sidebarAvatarForm').submit()">

                    <div class="avatar-wrap mx-auto mb-3" style="width:90px;height:90px"
                         onclick="document.getElementById('sidebarAvatarInput').click()" title="Klik untuk ganti foto">
                        <?php if ($avatarUrl): ?>
                        <img src="<?= $avatarUrl ?>?t=<?= time() ?>" alt="avatar"
                             style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--primary)">
                        <?php else: ?>
                        <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--rose));display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:2rem;color:white;font-weight:700;border:3px solid var(--primary)">
                            <?= $initials ?>
                        </div>
                        <?php endif; ?>
                        <div class="av-overlay"><i class="bi bi-camera-fill" style="font-size:1.1rem"></i><span>Ganti</span></div>
                    </div>
                </form>

                <?php if ($user['avatar']): ?>
                <form method="POST" class="mb-2">
                    <input type="hidden" name="action" value="remove_avatar">
                    <button class="btn btn-sm btn-outline-danger" style="font-size:.72rem;border-radius:20px"
                            onclick="return confirm('Hapus foto profil?')">
                        <i class="bi bi-trash me-1"></i>Hapus Foto
                    </button>
                </form>
                <?php endif; ?>

                <div class="fw-bold" style="color:var(--primary)"><?= sanitize($user['name']) ?></div>
                <div class="text-muted" style="font-size:.78rem"><?= sanitize($user['email']) ?></div>
                <?php if ($user['bio'] ?? ''): ?>
                <div class="mt-1 text-muted" style="font-size:.75rem;font-style:italic">"<?= sanitize($user['bio']) ?>"</div>
                <?php endif; ?>
            </div>

            <!-- Stat pills -->
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <div class="stat-pill"><div class="num"><?= $stats['total']??0 ?></div><div class="lbl">Pesanan</div></div>
                </div>
                <div class="col-6">
                    <div class="stat-pill"><div class="num"><?= $stats['delivered']??0 ?></div><div class="lbl">Selesai</div></div>
                </div>
                <div class="col-12">
                    <div class="stat-pill"><div class="num" style="font-size:1.05rem"><?= formatPrice($stats['spent']??0) ?></div><div class="lbl">Total Belanja</div></div>
                </div>
            </div>

            <!-- Nav -->
            <div class="bg-white border rounded-3 p-2" style="border-color:var(--border)!important">
                <?php
                $navs = [
                    ['profile',  'bi-person',     'Profil & Biodata'],
                    ['address',  'bi-geo-alt',    'Alamat Pengiriman'],
                    ['settings', 'bi-gear',       'Pengaturan'],
                    ['security', 'bi-shield-lock','Keamanan'],
                ];
                foreach ($navs as [$t,$ic,$lb]):
                ?>
                <a href="?tab=<?= $t ?>" class="sidebar-link mb-1 <?= $activeTab===$t?'active':'' ?>">
                    <i class="bi <?= $ic ?>"></i><?= $lb ?>
                </a>
                <?php endforeach; ?>
                <hr class="my-2" style="border-color:var(--border)">
                <a href="<?= APP_URL ?>/orders.php"  class="sidebar-link mb-1"><i class="bi bi-box"></i>Pesanan Saya</a>
                <a href="<?= APP_URL ?>/wishlist.php" class="sidebar-link mb-1"><i class="bi bi-heart"></i>Wishlist</a>
                <hr class="my-2" style="border-color:var(--border)">
                <a href="<?= APP_URL ?>/logout.php" class="sidebar-link" style="color:#e53935">
                    <i class="bi bi-box-arrow-right"></i>Keluar
                </a>
            </div>
        </div>

        <!-- ═══ MAIN ═══ -->
        <div class="col-lg-9">
            <?php displayFlash(); ?>

            <div class="bg-white border rounded-3 overflow-hidden" style="border-color:var(--border)!important">

                <!-- Tabs bar -->
                <div class="border-bottom px-3 pt-1" style="border-color:var(--border)!important">
                    <ul class="nav profile-tabs">
                        <?php foreach ($navs as [$t,$ic,$lb]): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeTab===$t?'active':'' ?>" href="?tab=<?= $t ?>">
                                <i class="bi <?= $ic ?> me-1"></i><?= $lb ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="p-4">

                <!-- ━━━━━━━━━━━━ TAB: PROFIL ━━━━━━━━━━━━ -->
                <?php if ($activeTab === 'profile'): ?>
                <form method="POST" enctype="multipart/form-data" id="profileForm">
                    <input type="hidden" name="action" value="update_profile">

                    <!-- Avatar uploader -->
                    <div class="d-flex align-items-center gap-4 mb-4 p-3 rounded-3"
                         style="background:var(--cream);border:1.5px dashed var(--border)">
                        <div class="avatar-wrap" style="flex-shrink:0" onclick="document.getElementById('mainAvatarInput').click()">
                            <?php if ($avatarUrl): ?>
                            <img src="<?= $avatarUrl ?>?t=<?= time() ?>" id="avatarPreview"
                                 style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--primary)">
                            <?php else: ?>
                            <div id="avatarPreview" style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--rose));display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:2rem;color:white;font-weight:700">
                                <?= $initials ?>
                            </div>
                            <?php endif; ?>
                            <div class="av-overlay"><i class="bi bi-camera-fill" style="font-size:1rem"></i></div>
                        </div>
                        <div>
                            <div class="fw-semibold mb-1" style="color:var(--primary)">Foto Profil</div>
                            <div class="text-muted mb-2" style="font-size:.8rem">JPG, PNG, WebP · Maks 3MB</div>
                            <button type="button" class="btn btn-sm me-2"
                                    style="background:var(--primary);color:white;border-radius:20px;font-size:.8rem"
                                    onclick="document.getElementById('mainAvatarInput').click()">
                                <i class="bi bi-upload me-1"></i>Pilih Foto
                            </button>
                            <?php if ($user['avatar']): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger"
                                    style="border-radius:20px;font-size:.8rem"
                                    onclick="if(confirm('Hapus foto?')){document.getElementById('removeAvatarHidden').click()}">
                                <i class="bi bi-trash me-1"></i>Hapus
                            </button>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="avatar" id="mainAvatarInput" accept="image/jpeg,image/png,image/webp"
                               style="display:none" onchange="previewAv(this)">
                    </div>

                    <h6 class="mb-3" style="color:var(--primary);font-size:.82rem;letter-spacing:1px;text-transform:uppercase;font-weight:700">
                        Informasi Pribadi
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required value="<?= sanitize($user['name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-muted" style="font-size:.75rem">(tidak bisa diubah)</span></label>
                            <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled style="background:var(--cream)">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">No. HP / WhatsApp</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:var(--cream);border-color:var(--border);font-size:.85rem">+62</span>
                                <input type="tel" class="form-control" name="phone" value="<?= sanitize($user['phone'] ?? '') ?>" placeholder="8xx-xxxx-xxxx">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Jenis Kelamin</label>
                            <select class="form-select" name="gender">
                                <option value="">Pilih...</option>
                                <option value="female"     <?= ($user['gender']??'')==='female'?'selected':'' ?>>Perempuan</option>
                                <option value="male"       <?= ($user['gender']??'')==='male'?'selected':'' ?>>Laki-laki</option>
                                <option value="prefer_not" <?= ($user['gender']??'')==='prefer_not'?'selected':'' ?>>Prefer not to say</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" class="form-control" name="birth_date"
                                   value="<?= sanitize($user['birth_date'] ?? '') ?>" max="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Bio <span class="text-muted" style="font-size:.75rem">opsional, maks 160 karakter</span></label>
                            <textarea class="form-control" name="bio" rows="2" maxlength="160"
                                      placeholder="Ceritakan sedikit tentang diri Anda..."
                                      id="bioField"><?= sanitize($user['bio'] ?? '') ?></textarea>
                            <div class="text-end text-muted" style="font-size:.72rem;margin-top:3px" id="bioCount"><?= strlen($user['bio']??'') ?>/160</div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn px-4" style="background:linear-gradient(135deg,var(--primary),var(--rose));color:white;border-radius:30px;font-weight:600">
                            <i class="bi bi-check-circle me-2"></i>Simpan Profil
                        </button>
                    </div>
                </form>
                <!-- hidden remove avatar btn -->
                <form method="POST" style="display:none">
                    <input type="hidden" name="action" value="remove_avatar">
                    <button type="submit" id="removeAvatarHidden"></button>
                </form>


                <!-- ━━━━━━━━━━━━ TAB: ALAMAT ━━━━━━━━━━━━ -->
                <?php elseif ($activeTab === 'address'): ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_profile">
                    <input type="hidden" name="name"       value="<?= sanitize($user['name']) ?>">
                    <input type="hidden" name="phone"      value="<?= sanitize($user['phone'] ?? '') ?>">
                    <input type="hidden" name="gender"     value="<?= sanitize($user['gender'] ?? '') ?>">
                    <input type="hidden" name="birth_date" value="<?= sanitize($user['birth_date'] ?? '') ?>">
                    <input type="hidden" name="bio"        value="<?= sanitize($user['bio'] ?? '') ?>">

                    <h6 class="mb-3" style="color:var(--primary);font-size:.82rem;letter-spacing:1px;text-transform:uppercase;font-weight:700">
                        <i class="bi bi-geo-alt me-2"></i>Alamat Pengiriman Utama
                    </h6>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Alamat Lengkap</label>
                            <textarea class="form-control" name="address" rows="3"
                                      placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan..."><?= sanitize($user['address'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kota / Kabupaten</label>
                            <input type="text" class="form-control" name="city" value="<?= sanitize($user['city'] ?? '') ?>" placeholder="Bandung">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Provinsi</label>
                            <select class="form-select" name="province">
                                <option value="">Pilih Provinsi...</option>
                                <?php
                                $provs = ['Aceh','Bali','Banten','Bengkulu','DI Yogyakarta','DKI Jakarta','Gorontalo',
                                    'Jambi','Jawa Barat','Jawa Tengah','Jawa Timur','Kalimantan Barat','Kalimantan Selatan',
                                    'Kalimantan Tengah','Kalimantan Timur','Kalimantan Utara','Kepulauan Bangka Belitung',
                                    'Kepulauan Riau','Lampung','Maluku','Maluku Utara','Nusa Tenggara Barat',
                                    'Nusa Tenggara Timur','Papua','Papua Barat','Riau','Sulawesi Barat','Sulawesi Selatan',
                                    'Sulawesi Tengah','Sulawesi Tenggara','Sulawesi Utara','Sumatera Barat',
                                    'Sumatera Selatan','Sumatera Utara'];
                                foreach ($provs as $p):
                                ?>
                                <option value="<?= $p ?>" <?= ($user['province']??'')===$p?'selected':'' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Kode Pos</label>
                            <input type="text" class="form-control" name="postal_code"
                                   value="<?= sanitize($user['postal_code'] ?? '') ?>" placeholder="40xxx" maxlength="10">
                        </div>
                    </div>

                    <div class="mt-3 p-3 rounded-3 d-flex gap-3" style="background:#fff8e1;border:1px solid #ffe082;font-size:.82rem;color:#5d4037">
                        <i class="bi bi-lightbulb" style="color:#f9a825;margin-top:1px"></i>
                        Alamat ini akan otomatis terisi saat checkout. Kamu bisa mengubahnya langsung di halaman checkout untuk pengiriman ke alamat lain.
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn px-4" style="background:linear-gradient(135deg,var(--primary),var(--rose));color:white;border-radius:30px;font-weight:600">
                            <i class="bi bi-check-circle me-2"></i>Simpan Alamat
                        </button>
                    </div>
                </form>


                <!-- ━━━━━━━━━━━━ TAB: PENGATURAN ━━━━━━━━━━━━ -->
                <?php elseif ($activeTab === 'settings'): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="save_settings">

                    <h6 class="mb-3" style="color:var(--primary);font-size:.82rem;letter-spacing:1px;text-transform:uppercase;font-weight:700">
                        <i class="bi bi-translate me-2"></i>Bahasa Aplikasi
                    </h6>
                    <div class="row g-3 mb-4">
                        <?php foreach ([['id','🇮🇩','Bahasa Indonesia','Tampilkan semua konten dalam Bahasa Indonesia'],
                                        ['en','🇬🇧','English','Display all content in English']] as [$code,$flag,$lname,$ldesc]): ?>
                        <div class="col-md-6">
                            <label class="d-block" style="cursor:pointer">
                                <input type="radio" name="lang" value="<?= $code ?>"
                                       <?= ($user['lang']??'id')===$code?'checked':'' ?>
                                       class="lang-radio d-none">
                                <div class="lang-card p-3 rounded-3 border d-flex align-items-center gap-3"
                                     style="transition:all .2s;border-color:<?= ($user['lang']??'id')===$code?'var(--primary)':'var(--border)' ?> !important;
                                            background:<?= ($user['lang']??'id')===$code?'var(--blush)':'white' ?>">
                                    <span style="font-size:2rem;flex-shrink:0"><?= $flag ?></span>
                                    <div>
                                        <div class="fw-semibold" style="font-size:.9rem;color:var(--primary)"><?= $lname ?></div>
                                        <div class="text-muted" style="font-size:.76rem"><?= $ldesc ?></div>
                                    </div>
                                    <?php if (($user['lang']??'id')===$code): ?>
                                    <i class="bi bi-check-circle-fill ms-auto" style="color:var(--primary)"></i>
                                    <?php endif; ?>
                                </div>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <h6 class="mb-1" style="color:var(--primary);font-size:.82rem;letter-spacing:1px;text-transform:uppercase;font-weight:700">
                        <i class="bi bi-bell me-2"></i>Notifikasi
                    </h6>
                    <div class="border rounded-3 px-3 mb-4" style="border-color:var(--border)!important">
                        <?php
                        $notifItems = [
                            ['notif_order','Notifikasi Pesanan','Update status pesanan, konfirmasi pembayaran & pengiriman.',($user['notif_order']??1)],
                            ['notif_promo','Promo & Flash Sale','Diskon eksklusif, koleksi baru & penawaran spesial.',($user['notif_promo']??1)],
                            ['newsletter', 'Newsletter Email','Inspirasi styling dan tips hijab ke email Anda.',($user['newsletter']??1)],
                        ];
                        foreach ($notifItems as [$nm,$lb,$desc,$val]):
                        ?>
                        <div class="setting-row">
                            <div>
                                <div class="fw-semibold" style="font-size:.9rem"><?= $lb ?></div>
                                <div class="text-muted" style="font-size:.79rem"><?= $desc ?></div>
                            </div>
                            <div class="form-check form-switch ms-3 mb-0">
                                <input class="form-check-input" type="checkbox" name="<?= $nm ?>"
                                       role="switch" <?= $val?'checked':'' ?>
                                       style="width:2.4rem;height:1.25rem;cursor:pointer">
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <h6 class="mb-2" style="color:var(--primary);font-size:.82rem;letter-spacing:1px;text-transform:uppercase;font-weight:700">
                        <i class="bi bi-eye me-2"></i>Tampilan
                    </h6>
                    <div class="border rounded-3 px-3 mb-4" style="border-color:var(--border)!important">
                        <div class="setting-row">
                            <div>
                                <div class="fw-semibold" style="font-size:.9rem">Mode Gelap (Dark Mode)</div>
                                <div class="text-muted" style="font-size:.79rem">Segera hadir — dalam pengembangan.</div>
                            </div>
                            <div class="form-check form-switch ms-3 mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" disabled
                                       style="width:2.4rem;height:1.25rem">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn px-4" style="background:linear-gradient(135deg,var(--primary),var(--rose));color:white;border-radius:30px;font-weight:600">
                        <i class="bi bi-check-circle me-2"></i>Simpan Pengaturan
                    </button>
                </form>


                <!-- ━━━━━━━━━━━━ TAB: KEAMANAN ━━━━━━━━━━━━ -->
                <?php elseif ($activeTab === 'security'): ?>

                <h6 class="mb-3" style="color:var(--primary);font-size:.82rem;letter-spacing:1px;text-transform:uppercase;font-weight:700">
                    <i class="bi bi-lock me-2"></i>Ubah Password
                </h6>
                <form method="POST" class="mb-5" id="pwdForm">
                    <input type="hidden" name="action" value="change_password">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Password Saat Ini</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="current_password" id="pwdCur" required placeholder="••••••••">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('pwdCur','eyeCur')">
                                    <i class="bi bi-eye" id="eyeCur"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6"></div>
                        <div class="col-md-6">
                            <label class="form-label">Password Baru</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="new_password" id="pwdNew" required
                                       placeholder="Min. 6 karakter" oninput="checkStrength(this.value)">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('pwdNew','eyeNew')">
                                    <i class="bi bi-eye" id="eyeNew"></i>
                                </button>
                            </div>
                            <div style="height:5px;background:var(--border);border-radius:3px;margin-top:6px">
                                <div id="strBar" style="height:100%;border-radius:3px;width:0;transition:all .3s"></div>
                            </div>
                            <div id="strLabel" style="font-size:.72rem;margin-top:3px;color:#999"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="confirm_password" id="pwdCon" required
                                       placeholder="Ulangi password baru" oninput="checkMatch()">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('pwdCon','eyeCon')">
                                    <i class="bi bi-eye" id="eyeCon"></i>
                                </button>
                            </div>
                            <div id="matchMsg" style="font-size:.72rem;margin-top:3px"></div>
                        </div>
                    </div>
                    <div class="mt-3 p-3 rounded-3" style="background:var(--cream);border:1px solid var(--border);font-size:.81rem;color:var(--text-muted)">
                        <i class="bi bi-shield-check me-2" style="color:var(--primary)"></i>
                        Tips: gunakan kombinasi huruf besar, angka, dan simbol. Minimal 8 karakter.
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn px-4" style="background:linear-gradient(135deg,var(--primary),var(--rose));color:white;border-radius:30px;font-weight:600">
                            <i class="bi bi-lock-fill me-2"></i>Ubah Password
                        </button>
                    </div>
                </form>

                <hr style="border-color:var(--border)">
                <h6 class="mt-4 mb-3" style="color:var(--primary);font-size:.82rem;letter-spacing:1px;text-transform:uppercase;font-weight:700">
                    <i class="bi bi-display me-2"></i>Sesi Aktif
                </h6>
                <div class="p-3 rounded-3 d-flex align-items-center gap-3 mb-4" style="background:var(--cream);border:1px solid var(--border)">
                    <i class="bi bi-laptop" style="font-size:1.5rem;color:var(--primary)"></i>
                    <div class="flex-grow-1">
                        <div class="fw-semibold" style="font-size:.9rem">Sesi Saat Ini</div>
                        <div class="text-muted" style="font-size:.78rem">Anda sedang aktif di perangkat ini.</div>
                    </div>
                    <a href="<?= APP_URL ?>/logout.php" class="btn btn-sm btn-outline-danger" style="border-radius:20px">
                        <i class="bi bi-box-arrow-right me-1"></i>Keluar
                    </a>
                </div>

                <hr style="border-color:#f48fb1">
                <h6 class="mt-4 mb-2" style="color:#b71c1c;font-size:.82rem;letter-spacing:1px;text-transform:uppercase;font-weight:700">
                    <i class="bi bi-exclamation-triangle me-2"></i>Zona Berbahaya
                </h6>
                <div class="p-4 rounded-3" style="background:#fce4ec;border:1px solid #f48fb1">
                    <div class="fw-semibold mb-1" style="color:#b71c1c">Hapus Akun Secara Permanen</div>
                    <div class="text-muted mb-3" style="font-size:.83rem">
                        Semua data termasuk riwayat pesanan akan dihapus. Tindakan ini <strong>tidak bisa dibatalkan</strong>.
                    </div>
                    <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteAccount"
                            style="border-radius:20px">
                        <i class="bi bi-trash3 me-2"></i>Hapus Akun Saya
                    </button>
                </div>
                <?php endif; ?>

                </div><!-- /p-4 -->
            </div><!-- /card -->
        </div>
    </div>
</div>

<!-- Modal: Hapus Akun -->
<div class="modal fade" id="modalDeleteAccount" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 rounded-4" style="box-shadow:0 16px 60px rgba(183,29,29,.2)">
            <div class="modal-header border-0" style="background:#fce4ec">
                <div>
                    <h5 class="modal-title" style="color:#b71c1c;font-family:'Cormorant Garamond',serif">Hapus Akun?</h5>
                    <p class="text-muted mb-0" style="font-size:.8rem">Tidak bisa dibatalkan.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-3" style="font-size:.87rem">Masukkan password Anda untuk konfirmasi.</p>
                <form method="POST">
                    <input type="hidden" name="action" value="delete_account">
                    <div class="mb-3">
                        <input type="password" class="form-control" name="confirm_delete_password" required placeholder="Password Anda">
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-danger" style="border-radius:30px">
                            <i class="bi bi-trash3 me-2"></i>Ya, Hapus Akun
                        </button>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" style="border-radius:30px">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function previewAv(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const prev = document.getElementById('avatarPreview');
        if (prev.tagName === 'IMG') {
            prev.src = e.target.result;
        } else {
            const img = document.createElement('img');
            img.id = 'avatarPreview';
            img.src = e.target.result;
            img.style = 'width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--primary)';
            prev.replaceWith(img);
        }
    };
    reader.readAsDataURL(input.files[0]);
}

function togglePwd(id, eid) {
    const i = document.getElementById(id), e = document.getElementById(eid);
    i.type = i.type === 'password' ? 'text' : 'password';
    e.className = i.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}

function checkStrength(v) {
    const bar = document.getElementById('strBar'), lbl = document.getElementById('strLabel');
    if (!bar) return;
    let s = 0;
    if (v.length >= 6)  s++;
    if (v.length >= 10) s++;
    if (/[A-Z]/.test(v)) s++;
    if (/[0-9]/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    const clr = ['','#f44336','#ff9800','#ffc107','#4caf50','#2e7d32'];
    const lbs = ['','Sangat Lemah','Lemah','Cukup','Kuat','Sangat Kuat'];
    bar.style.width = (s*20)+'%'; bar.style.background = clr[s]||'#eee';
    lbl.textContent = lbs[s]||''; lbl.style.color = clr[s]||'#999';
}

function checkMatch() {
    const a = document.getElementById('pwdNew'), b = document.getElementById('pwdCon');
    const m = document.getElementById('matchMsg');
    if (!a||!b||!m) return;
    if (b.value.length === 0) { m.textContent=''; return; }
    if (a.value === b.value) { m.textContent='✓ Password cocok'; m.style.color='#4caf50'; }
    else                     { m.textContent='✗ Password tidak cocok'; m.style.color='#f44336'; }
}

// Bio counter
const bioF = document.getElementById('bioField');
const bioC = document.getElementById('bioCount');
if (bioF && bioC) bioF.addEventListener('input', () => bioC.textContent = bioF.value.length + '/160');

// Lang card interaktif
document.querySelectorAll('.lang-radio').forEach(r => {
    r.addEventListener('change', function() {
        document.querySelectorAll('.lang-card').forEach(c => {
            c.style.borderColor = 'var(--border)';
            c.style.background = 'white';
            const ic = c.querySelector('.bi-check-circle-fill');
            if (ic) ic.remove();
        });
        const card = this.closest('label').querySelector('.lang-card');
        card.style.borderColor = 'var(--primary)';
        card.style.background = 'var(--blush)';
        const chk = document.createElement('i');
        chk.className = 'bi bi-check-circle-fill ms-auto';
        chk.style.color = 'var(--primary)';
        card.appendChild(chk);
    });
});
</script>

<?php include 'includes/footer.php'; ?>
