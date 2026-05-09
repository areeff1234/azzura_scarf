<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?>Azzura Scarf | Hijab Premium Indonesia</title>
    <meta name="description" content="Azzura Scarf - Toko hijab premium Indonesia. Koleksi hijab segi empat, pashmina, bergo dan aksesoris berkualitas tinggi.">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
    <!-- Dark Mode Nexus Theme -->
    <link href="<?= APP_URL ?>/assets/css/dark-nexus.css" rel="stylesheet">
    <!-- Nexus dark mode: apply before paint to prevent flash -->
    <script>
    (function(){
        var t = localStorage.getItem('azzura_theme');
        if(t === 'nexus') document.documentElement.setAttribute('data-theme','nexus');
    })();
    </script>
    <style>
        /* ===== PRELOADER ===== */
        #preloader {
            position: fixed; inset: 0; z-index: 99999;
            background: #fdf5f7;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            transition: opacity 0.5s ease, visibility 0.5s ease;
        }
        #preloader.hide { opacity: 0; visibility: hidden; }
        .preloader-logo {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.4rem; color: var(--primary);
            letter-spacing: 5px;
            animation: preloaderPulse 1.4s ease-in-out infinite;
        }
        .preloader-sub {
            font-size: 0.65rem; letter-spacing: 7px;
            color: var(--accent); font-weight: 600; margin-top: -4px;
            animation: preloaderPulse 1.4s ease-in-out infinite;
        }
        .preloader-dots { display: flex; gap: 8px; margin-top: 22px; }
        .preloader-dots span {
            width: 9px; height: 9px; border-radius: 50%;
            background: var(--primary);
            animation: preloaderBounce 1.1s ease-in-out infinite;
        }
        .preloader-dots span:nth-child(2) { animation-delay: 0.18s; background: var(--rose); }
        .preloader-dots span:nth-child(3) { animation-delay: 0.36s; background: var(--accent); }
        @keyframes preloaderPulse { 0%,100%{opacity:1} 50%{opacity:0.4} }
        @keyframes preloaderBounce { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-11px)} }

        /* ===== LOGIN PILL BUTTON ===== */
        .login-pill {
            display: flex; align-items: center; gap: 7px;
            background: linear-gradient(135deg, var(--primary), var(--rose));
            color: white; padding: 8px 18px; border-radius: 30px;
            font-size: 0.85rem; font-weight: 500; border: none;
            cursor: pointer; transition: var(--transition);
            text-decoration: none; white-space: nowrap;
        }
        .login-pill:hover { opacity: 0.9; color: white; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(196,99,122,0.35); }
        .login-dropdown-card {
            border: none !important;
            box-shadow: 0 8px 40px rgba(196,99,122,0.18) !important;
            border-radius: 18px !important; overflow: hidden;
            min-width: 270px !important; padding: 0 !important;
        }
        .login-choice {
            display: flex; align-items: center; gap: 14px;
            padding: 14px 16px; text-decoration: none;
            transition: var(--transition); color: var(--text-dark);
            border: none; background: white;
        }
        .login-choice:hover { background: var(--blush); color: var(--primary); }
        .login-choice-icon {
            width: 46px; height: 46px; border-radius: 12px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.35rem;
        }

        /* ===== MODAL LOGIN GATE ===== */
        #loginGateModal .modal-content {
            border: none; border-radius: 20px;
            overflow: hidden; box-shadow: 0 16px 60px rgba(196,99,122,0.22);
        }
    </style>
</head>
<body>

<!-- Preloader -->
<div id="preloader">
    <div class="preloader-logo">Azzura</div>
    <div class="preloader-sub">SCARF</div>
    <div class="preloader-dots"><span></span><span></span><span></span></div>
</div>
<script>
    window.addEventListener('load', function() {
        var pl = document.getElementById('preloader');
        if (pl) setTimeout(function(){ pl.classList.add('hide'); }, 300);
    });
    setTimeout(function(){ var pl=document.getElementById('preloader'); if(pl) pl.classList.add('hide'); }, 2500);
</script>

<!-- Modal: Login Required (untuk beli) -->
<div class="modal fade" id="loginGateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="text-center p-4" style="background:linear-gradient(135deg,var(--blush),var(--cream))">
                <div style="width:64px;height:64px;background:linear-gradient(135deg,var(--primary),var(--rose));border-radius:20px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:1.8rem;color:white">
                    <i class="bi bi-bag-heart"></i>
                </div>
                <h5 style="font-family:'Cormorant Garamond',serif;color:var(--primary);font-size:1.4rem">Login Dulu, Yuk!</h5>
                <p class="text-muted mb-4" style="font-size:0.9rem">Kamu perlu login untuk bisa berbelanja di Azzura Scarf.</p>
                <div class="d-flex flex-column gap-2">
                    <a href="<?= APP_URL ?>/login.php" class="btn" style="background:linear-gradient(135deg,var(--primary),var(--rose));color:white;border-radius:30px;padding:10px">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk Sekarang
                    </a>
                    <a href="<?= APP_URL ?>/register.php" class="btn btn-outline-secondary" style="border-radius:30px;padding:10px">
                        <i class="bi bi-person-plus me-2"></i>Buat Akun Baru
                    </a>
                    <button class="btn btn-link text-muted" style="font-size:0.82rem" data-bs-dismiss="modal">Lanjut Belanja dulu →</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Announcement Bar -->
<div class="announcement-bar">
    <div class="container">
        <div class="d-flex justify-content-center align-items-center gap-4 py-2">
            <span><i class="bi bi-truck me-1"></i> Gratis ongkir pembelian min. <?= formatPrice(FREE_SHIPPING_MIN) ?></span>
            <span class="d-none d-md-inline">|</span>
            <span class="d-none d-md-inline"><i class="bi bi-shield-check me-1"></i> 100% Produk Original</span>
            <span class="d-none d-md-inline">|</span>
            <span class="d-none d-md-inline"><i class="bi bi-arrow-return-left me-1"></i> Free Return 7 Hari</span>
        </div>
    </div>
</div>

<!-- Main Navigation -->
<nav class="navbar navbar-expand-lg navbar-light sticky-top main-navbar">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= APP_URL ?>">
            <div class="brand-icon">
                <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
                    <circle cx="16" cy="16" r="15" stroke="currentColor" stroke-width="1.5"/>
                    <path d="M8 16 Q12 8 16 16 Q20 24 24 16" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/>
                    <path d="M8 20 Q12 12 16 20 Q20 28 24 20" stroke="currentColor" stroke-width="1" fill="none" stroke-linecap="round" opacity="0.5"/>
                </svg>
            </div>
            <div>
                <span class="brand-name">Azzura</span>
                <span class="brand-sub d-block">SCARF</span>
            </div>
        </a>

        <!-- Search Bar (Desktop) -->
        <div class="navbar-search d-none d-lg-flex mx-4 flex-grow-1">
            <form action="<?= APP_URL ?>/products.php" method="GET" class="d-flex w-100">
                <div class="input-group search-group">
                    <input type="text" class="form-control" name="q" placeholder="Cari hijab, pashmina, bergo..." 
                           value="<?= isset($_GET['q']) ? sanitize($_GET['q']) : '' ?>">
                    <button class="btn btn-search" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Nav Icons -->
        <div class="navbar-icons d-flex align-items-center gap-2 gap-md-3">
            <!-- Wishlist -->
            <a href="<?= APP_URL ?>/wishlist.php" class="nav-icon-btn d-none d-md-flex" title="Wishlist">
                <i class="bi bi-heart"></i>
            </a>

            <!-- Cart -->
            <a href="<?= APP_URL ?>/cart.php" class="nav-icon-btn position-relative" title="Keranjang">
                <i class="bi bi-bag"></i>
                <?php $cartCount = getCartCount(); if ($cartCount > 0): ?>
                <span class="cart-badge"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>

            <!-- User -->
            <?php if (isLoggedIn()): 
                $__navUser   = getCurrentUser();
                // Guard: getCurrentUser() returns false if query fails or session stale
                if (!is_array($__navUser)) { $__navUser = ['name'=>$_SESSION['user_name']??'User','email'=>'','avatar'=>null,'role'=>'customer']; }
                $__avatarUrl = getUserAvatar($__navUser['avatar'] ?? null, $__navUser['name'] ?? 'User');
            ?>
            <div class="dropdown">
                <button class="nav-icon-btn dropdown-toggle p-0" data-bs-toggle="dropdown" style="border:none;background:none;width:38px;height:38px;border-radius:50%;overflow:hidden;position:relative">
                    <?php if ($__avatarUrl): ?>
                    <img src="<?= $__avatarUrl ?>" alt="avatar" style="width:38px;height:38px;object-fit:cover;border-radius:50%;border:2px solid var(--primary)">
                    <?php else: ?>
                    <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--rose));display:flex;align-items:center;justify-content:center;font-size:0.85rem;font-weight:700;color:white;border:2px solid var(--primary)">
                        <?= getUserInitials($__navUser['name']) ?>
                    </div>
                    <?php endif; ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end user-dropdown" style="min-width:220px;border-radius:16px;border:none;box-shadow:0 8px 40px rgba(196,99,122,0.18);overflow:hidden;padding:0">
                    <li>
                        <div class="d-flex align-items-center gap-3 p-3" style="background:linear-gradient(135deg,var(--blush),var(--cream));border-bottom:1px solid var(--border)">
                            <?php if ($__avatarUrl): ?>
                            <img src="<?= $__avatarUrl ?>" style="width:44px;height:44px;border-radius:50%;object-fit:cover;flex-shrink:0;border:2px solid var(--primary)">
                            <?php else: ?>
                            <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--rose));display:flex;align-items:center;justify-content:center;font-size:1rem;font-weight:700;color:white;flex-shrink:0">
                                <?= getUserInitials($__navUser['name']) ?>
                            </div>
                            <?php endif; ?>
                            <div style="overflow:hidden">
                                <div class="fw-semibold text-truncate" style="color:var(--primary);font-size:0.92rem;max-width:130px"><?= sanitize($__navUser['name']) ?></div>
                                <div class="text-muted text-truncate" style="font-size:0.75rem;max-width:130px"><?= sanitize($__navUser['email']) ?></div>
                            </div>
                        </div>
                    </li>
                    <li><a class="dropdown-item py-2" href="<?= APP_URL ?>/account.php"><i class="bi bi-person me-2" style="color:var(--primary)"></i>Profil Saya</a></li>
                    <li><a class="dropdown-item py-2" href="<?= APP_URL ?>/account.php?tab=settings"><i class="bi bi-gear me-2" style="color:var(--accent)"></i>Pengaturan</a></li>
                    <li><a class="dropdown-item py-2" href="<?= APP_URL ?>/orders.php"><i class="bi bi-box me-2" style="color:var(--accent)"></i>Pesanan Saya</a></li>
                    <li><a class="dropdown-item py-2" href="<?= APP_URL ?>/wishlist.php"><i class="bi bi-heart me-2" style="color:var(--rose)"></i>Wishlist</a></li>
                    <?php if (isAdmin()): ?>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li><a class="dropdown-item py-2 text-primary" href="<?= APP_URL ?>/admin/"><i class="bi bi-speedometer2 me-2"></i>Dashboard Admin</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li><a class="dropdown-item py-2 text-danger" href="<?= APP_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                </ul>
            </div>
            <?php else: ?>
            <div class="dropdown">
                <button class="login-pill dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" style="border:none">
                    <i class="bi bi-person-circle"></i> Masuk
                </button>
                <ul class="dropdown-menu dropdown-menu-end login-dropdown-card">
                    <li>
                        <div class="px-4 pt-4 pb-2 text-center" style="border-bottom:1px solid var(--border)">
                            <div style="font-family:'Cormorant Garamond',serif;font-size:1.3rem;color:var(--primary)">Selamat Datang!</div>
                            <div class="text-muted" style="font-size:0.82rem">Pilih tipe akun kamu</div>
                        </div>
                    </li>
                    <li>
                        <div class="p-3 d-flex flex-column gap-2">
                            <a href="<?= APP_URL ?>/login.php?as=user" class="login-choice rounded-3">
                                <div class="login-choice-icon" style="background:var(--blush);color:var(--primary)">
                                    <i class="bi bi-person"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold" style="font-size:0.92rem">Masuk sebagai Pelanggan</div>
                                    <div class="text-muted" style="font-size:0.77rem">Belanja, wishlist & kelola pesanan</div>
                                </div>
                            </a>
                            <a href="<?= APP_URL ?>/login.php?as=admin" class="login-choice rounded-3">
                                <div class="login-choice-icon" style="background:#fce4ec;color:var(--rose)">
                                    <i class="bi bi-speedometer2"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold" style="font-size:0.92rem">Masuk sebagai Admin</div>
                                    <div class="text-muted" style="font-size:0.77rem">Kelola toko, produk & pesanan</div>
                                </div>
                            </a>
                        </div>
                    </li>
                    <li>
                        <div class="px-4 pb-3 text-center" style="border-top:1px solid var(--border)">
                            <span class="text-muted" style="font-size:0.82rem">Belum punya akun? </span>
                            <a href="<?= APP_URL ?>/register.php" style="color:var(--primary);font-weight:600;font-size:0.82rem">Daftar Gratis</a>
                        </div>
                    </li>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Mobile Toggle -->
            <button class="navbar-toggler border-0 ms-1" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
    </div>

    <!-- Navigation Menu -->
    <div class="collapse navbar-collapse" id="navMenu">
        <div class="container">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center w-100">
                <!-- Mobile Search -->
                <form action="<?= APP_URL ?>/products.php" method="GET" class="d-lg-none my-3">
                    <div class="input-group">
                        <input type="text" class="form-control" name="q" placeholder="Cari produk...">
                        <button class="btn btn-dark" type="submit"><i class="bi bi-search"></i></button>
                    </div>
                </form>

                <ul class="navbar-nav me-auto gap-lg-1">
                    <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="<?= APP_URL ?>">Beranda</a></li>
                    
                    <!-- Categories Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="<?= APP_URL ?>/products.php" data-bs-toggle="dropdown">Produk</a>
                        <ul class="dropdown-menu mega-menu">
                            <?php
                            $db = getDB();
                            $cats = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
                            foreach ($cats as $cat):
                            ?>
                            <li><a class="dropdown-item" href="<?= APP_URL ?>/products.php?category=<?= $cat['slug'] ?>">
                                <?= sanitize($cat['name']) ?>
                            </a></li>
                            <?php endforeach; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item fw-semibold" href="<?= APP_URL ?>/products.php">Semua Produk</a></li>
                        </ul>
                    </li>
                    
                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/products.php?filter=new">Terbaru</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/products.php?filter=sale">Promo</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/about.php">Tentang Kami</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/contact.php">Kontak</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Flash Messages -->
<div class="container mt-3">
    <?php displayFlash(); ?>
</div>
