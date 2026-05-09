<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?>Admin Azzura Scarf</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <meta name="app-url" content="<?= APP_URL ?>">
    <style>
        body { display:flex; background:#f8f5f2; }
        .admin-brand { padding:1.5rem 1.5rem 1rem; border-bottom:1px solid rgba(255,255,255,0.08); }
        .admin-brand .brand-name { font-size:1.2rem; }
        .admin-nav-section { padding:1rem 1rem 0.5rem; font-size:0.7rem; letter-spacing:2px; text-transform:uppercase; color:rgba(255,255,255,0.3); }
        @media(max-width:768px) { .admin-sidebar { position:fixed;z-index:999;transform:translateX(-100%); } .admin-sidebar.open { transform:translateX(0); } .admin-content { margin-left:0!important; } }
    </style>
</head>
<body>

<!-- Sidebar -->
<aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-brand">
        <div class="d-flex align-items-center gap-2">
            <svg width="28" height="28" viewBox="0 0 32 32" fill="none"><circle cx="16" cy="16" r="15" stroke="rgba(196,146,106,0.6)" stroke-width="1.5"/><path d="M8 16 Q12 8 16 16 Q20 24 24 16" stroke="rgba(196,146,106,0.8)" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>
            <div>
                <span class="brand-name text-white">Azzura</span>
                <span class="brand-sub d-block" style="color:var(--accent);letter-spacing:4px;font-size:9px">SCARF</span>
            </div>
        </div>
    </div>

    <nav class="py-2">
        <div class="admin-nav-section">Menu Utama</div>
        <a href="<?= APP_URL ?>/admin/" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='index.php'&&dirname($_SERVER['PHP_SELF'])===dirname(__FILE__)?'active':'' ?>"><i class="bi bi-speedometer2"></i>Dashboard</a>
        <a href="<?= APP_URL ?>/admin/orders.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='orders.php'?'active':'' ?>"><i class="bi bi-bag-check"></i>Pesanan</a>
        <a href="<?= APP_URL ?>/admin/returns.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='returns.php'?'active':'' ?>" style="position:relative">
            <i class="bi bi-arrow-return-left"></i>Retur
            <?php 
            $returNotif = 0;
            try { $returNotif = $db->query("SELECT COUNT(*) FROM returns WHERE status='pending'")->fetchColumn(); } catch(Exception $e){}
            if ($returNotif > 0): ?>
            <span style="margin-left:auto;background:var(--rose);color:white;font-size:0.65rem;min-width:18px;height:18px;border-radius:9px;display:flex;align-items:center;justify-content:center;padding:0 4px"><?= $returNotif ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= APP_URL ?>/admin/products.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='products.php'?'active':'' ?>"><i class="bi bi-box-seam"></i>Produk</a>
        <a href="<?= APP_URL ?>/admin/stock.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='stock.php'?'active':'' ?>"><i class="bi bi-layers"></i>Stok FIFO</a>
        <a href="<?= APP_URL ?>/admin/categories.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='categories.php'?'active':'' ?>"><i class="bi bi-grid"></i>Kategori</a>
        <a href="<?= APP_URL ?>/admin/banners.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='banners.php'?'active':'' ?>"><i class="bi bi-images"></i>Banner Slider</a>
        <div class="admin-nav-section">Pelanggan</div>
        <a href="<?= APP_URL ?>/admin/users.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='users.php'?'active':'' ?>"><i class="bi bi-people"></i>Pelanggan</a>
        <a href="<?= APP_URL ?>/admin/chat.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='chat.php'?'active':'' ?>" id="chatNavLink" style="position:relative">
            <i class="bi bi-chat-dots"></i>Live Chat
            <span id="adminChatBadge" style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:#e74c3c;color:#fff;border-radius:50%;width:18px;height:18px;font-size:.65rem;font-weight:700;display:none;align-items:center;justify-content:center"></span>
        </a>
        <a href="<?= APP_URL ?>/admin/coupons.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='coupons.php'?'active':'' ?>"><i class="bi bi-tag"></i>Kupon</a>
        <div class="admin-nav-section">Keuangan</div>
        <a href="<?= APP_URL ?>/admin/accounting.php" class="admin-nav-link <?= basename($_SERVER['PHP_SELF'])==='accounting.php'?'active':'' ?>"><i class="bi bi-journal-richtext"></i>Akuntansi</a>
        <div class="admin-nav-section">Pengaturan</div>
        <a href="<?= APP_URL ?>" class="admin-nav-link" target="_blank"><i class="bi bi-globe"></i>Lihat Toko</a>
        <a href="<?= APP_URL ?>/logout.php" class="admin-nav-link" style="color:rgba(255,100,100,0.8)!important"><i class="bi bi-box-arrow-right"></i>Keluar</a>
    </nav>
</aside>

<!-- Main Content -->
<main class="admin-content flex-grow-1" style="margin-left:260px">
    <!-- Top Bar -->
    <div class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center sticky-top" style="z-index:100">
        <div class="d-flex align-items-center gap-3">
            <button id="sidebarToggle" class="btn btn-sm d-lg-none" style="background:var(--blush);border:none"><i class="bi bi-list fs-5"></i></button>
            <h6 class="mb-0" style="color:var(--primary)"><?= $pageTitle ?? 'Admin' ?></h6>
        </div>
        <div class="d-flex align-items-center gap-3">
            <?php $pend = $db->query("SELECT COUNT(*) FROM orders WHERE order_status='pending'")->fetchColumn(); if ($pend): ?>
            <a href="<?= APP_URL ?>/admin/orders.php" class="position-relative text-muted text-decoration-none">
                <i class="bi bi-bell fs-5"></i>
                <span style="position:absolute;top:-4px;right:-6px;background:var(--rose);color:white;font-size:0.65rem;width:16px;height:16px;border-radius:50%;display:flex;align-items:center;justify-content:center"><?= $pend ?></span>
            </a>
            <?php endif; ?>
            <?php 
            $returPend = 0;
            try { $returPend = $db->query("SELECT COUNT(*) FROM returns WHERE status='pending'")->fetchColumn(); } catch(Exception $e){}
            if ($returPend > 0): ?>
            <a href="<?= APP_URL ?>/admin/returns.php" class="position-relative text-muted text-decoration-none" title="Permintaan Retur">
                <i class="bi bi-arrow-return-left fs-5"></i>
                <span style="position:absolute;top:-4px;right:-6px;background:#e8607a;color:white;font-size:0.65rem;width:16px;height:16px;border-radius:50%;display:flex;align-items:center;justify-content:center"><?= $returPend ?></span>
            </a>
            <?php endif; ?>
            <div class="d-flex align-items-center gap-2">
                <div style="width:32px;height:32px;background:linear-gradient(135deg,var(--secondary),var(--accent));border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:0.85rem"><?= strtoupper(substr($_SESSION['user_name']??'A',0,1)) ?></div>
                <span style="font-size:0.88rem;font-weight:500;color:var(--primary)"><?= sanitize($_SESSION['user_name']??'Admin') ?></span>
            </div>
        </div>
    </div>

    <!-- Flash Messages -->
    <div class="px-4 pt-3"><?php displayFlash(); ?></div>
