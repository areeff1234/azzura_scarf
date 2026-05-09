<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Manajemen Stok FIFO';

// Handle: Tambah batch masuk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'add_batch') {
        $product_id  = (int)($_POST['product_id'] ?? 0);
        $qty         = (int)($_POST['quantity'] ?? 0);
        $cost        = (float)($_POST['cost_price'] ?? 0);
        $notes       = sanitize($_POST['notes'] ?? '');
        $received_at = sanitize($_POST['received_at'] ?? date('Y-m-d'));

        if ($product_id && $qty > 0) {
            // Insert batch
            $db->prepare("INSERT INTO stock_batches (product_id, quantity_in, quantity_remaining, cost_price, notes, received_at) VALUES (?,?,?,?,?,?)")
               ->execute([$product_id, $qty, $qty, $cost, $notes, $received_at]);

            // Update product stock
            $db->prepare("UPDATE products SET stock = stock + ? WHERE id=?")
               ->execute([$qty, $product_id]);

            flashMessage('success', "Batch stok berhasil ditambahkan (+{$qty} unit).");
        } else {
            flashMessage('danger', 'Produk dan jumlah wajib diisi.');
        }
        redirect('/admin/stock.php');
    }

    // Handle: Manual deduct (koreksi stok - FIFO order)
    if ($_POST['action'] === 'deduct') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $qty_out    = (int)($_POST['qty_out'] ?? 0);
        $reason     = sanitize($_POST['reason'] ?? '');

        if ($product_id && $qty_out > 0) {
            // Check available stock
            $avail = (int)$db->prepare("SELECT stock FROM products WHERE id=?")->execute([$product_id]) ? $db->query("SELECT stock FROM products WHERE id=$product_id")->fetchColumn() : 0;
            $stmt_avail = $db->prepare("SELECT stock FROM products WHERE id=?");
            $stmt_avail->execute([$product_id]);
            $avail = (int)$stmt_avail->fetchColumn();

            if ($qty_out > $avail) {
                flashMessage('danger', "Stok tidak cukup. Stok tersedia: {$avail} unit.");
                redirect('/admin/stock.php');
            }

            // FIFO deduction: ambil dari batch terlama dulu
            $remaining_to_deduct = $qty_out;
            $batches = $db->prepare("SELECT * FROM stock_batches WHERE product_id=? AND quantity_remaining > 0 ORDER BY received_at ASC, id ASC");
            $batches->execute([$product_id]);
            $batches = $batches->fetchAll();

            foreach ($batches as $batch) {
                if ($remaining_to_deduct <= 0) break;
                $take = min($batch['quantity_remaining'], $remaining_to_deduct);
                $new_rem = $batch['quantity_remaining'] - $take;
                $db->prepare("UPDATE stock_batches SET quantity_remaining=? WHERE id=?")
                   ->execute([$new_rem, $batch['id']]);
                $remaining_to_deduct -= $take;
            }

            // Update product stock
            $db->prepare("UPDATE products SET stock = stock - ? WHERE id=?")
               ->execute([$qty_out, $product_id]);

            // Log deduction
            $db->prepare("INSERT INTO stock_deductions (product_id, quantity_out, reason, deducted_at) VALUES (?,?,?,NOW())")
               ->execute([$product_id, $qty_out, $reason]);

            flashMessage('success', "Stok berhasil dikurangi (-{$qty_out} unit) dengan metode FIFO.");
        } else {
            flashMessage('danger', 'Pilih produk dan masukkan jumlah yang valid.');
        }
        redirect('/admin/stock.php');
    }
}

// Filter
$filter_product = (int)($_GET['product'] ?? 0);
$filter_type    = sanitize($_GET['type'] ?? 'all'); // all | batches | deductions

// Get all products for dropdown
$products = $db->query("SELECT id, name, stock FROM products WHERE status='active' ORDER BY name")->fetchAll();

// Get stock batches (FIFO queue)
$batch_where  = $filter_product ? "WHERE sb.product_id = $filter_product" : "";
$batches_all  = $db->query("
    SELECT sb.*, p.name as product_name, p.stock as current_stock
    FROM stock_batches sb
    JOIN products p ON sb.product_id = p.id
    $batch_where
    ORDER BY sb.product_id, sb.received_at ASC, sb.id ASC
    LIMIT 200
")->fetchAll();

// Get deduction log
$deduct_where = $filter_product ? "WHERE sd.product_id = $filter_product" : "";
$deductions   = $db->query("
    SELECT sd.*, p.name as product_name
    FROM stock_deductions sd
    JOIN products p ON sd.product_id = p.id
    $deduct_where
    ORDER BY sd.deducted_at DESC
    LIMIT 100
")->fetchAll();

// Summary per product: FIFO layers
$summary_where = $filter_product ? "AND sb.product_id = $filter_product" : "";
$fifo_summary  = $db->query("
    SELECT
        p.id, p.name, p.stock as current_stock,
        COUNT(sb.id) as total_batches,
        SUM(CASE WHEN sb.quantity_remaining > 0 THEN 1 ELSE 0 END) as active_batches,
        MIN(CASE WHEN sb.quantity_remaining > 0 THEN sb.received_at END) as oldest_batch_date,
        AVG(CASE WHEN sb.quantity_remaining > 0 THEN sb.cost_price END) as avg_cost,
        MIN(CASE WHEN sb.quantity_remaining > 0 THEN sb.cost_price END) as min_cost,
        MAX(CASE WHEN sb.quantity_remaining > 0 THEN sb.cost_price END) as max_cost
    FROM products p
    LEFT JOIN stock_batches sb ON p.id = sb.product_id $summary_where
    WHERE p.status = 'active'
    GROUP BY p.id, p.name, p.stock
    ORDER BY p.name
")->fetchAll();

include 'admin-header.php';
?>

<div class="p-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">
                <i class="bi bi-layers me-2"></i>Manajemen Stok FIFO
            </h4>
            <p class="text-muted small mb-0">First In, First Out — stok yang masuk lebih awal dikeluarkan terlebih dahulu</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-sm" style="background:var(--primary);color:var(--accent-light)" data-bs-toggle="modal" data-bs-target="#modalAddBatch">
                <i class="bi bi-plus-lg me-1"></i>Terima Stok Baru
            </button>
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalDeduct">
                <i class="bi bi-dash-lg me-1"></i>Koreksi / Keluarkan Stok
            </button>
        </div>
    </div>

    <!-- FIFO Info Banner -->
    <div class="alert mb-4 d-flex align-items-start gap-3" style="background:linear-gradient(135deg,#fdf6ee,#fef9f5);border:1px solid var(--accent);border-radius:var(--radius)">
        <div style="background:var(--accent);color:white;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-weight:700">i</div>
        <div>
            <strong style="color:var(--primary)">Cara Kerja Sistem FIFO</strong>
            <p class="mb-0 text-muted small mt-1">
                Setiap kali stok masuk, sistem mencatat batch beserta tanggal & harga modal. Saat stok dikeluarkan (penjualan/koreksi), sistem otomatis menggunakan batch yang <strong>paling lama masuk terlebih dahulu</strong>. Ini memastikan rotasi stok yang optimal dan perhitungan HPP yang akurat.
            </p>
        </div>
    </div>

    <!-- Filter -->
    <div class="bg-white border rounded-3 p-3 mb-4">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small text-muted mb-1">Filter Produk</label>
                <select class="form-select form-select-sm" name="product">
                    <option value="">Semua Produk</option>
                    <?php foreach ($products as $pr): ?>
                    <option value="<?= $pr['id'] ?>" <?= $filter_product==$pr['id']?'selected':'' ?>>
                        <?= sanitize($pr['name']) ?> (Stok: <?= $pr['stock'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Tampilkan</label>
                <select class="form-select form-select-sm" name="type">
                    <option value="all" <?= $filter_type==='all'?'selected':'' ?>>Semua Tab</option>
                    <option value="summary" <?= $filter_type==='summary'?'selected':'' ?>>Ringkasan Saja</option>
                    <option value="batches" <?= $filter_type==='batches'?'selected':'' ?>>Riwayat Batch Masuk</option>
                    <option value="deductions" <?= $filter_type==='deductions'?'selected':'' ?>>Riwayat Pengurangan</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm flex-fill" style="background:var(--primary);color:var(--accent-light)">Terapkan</button>
                <a href="<?= APP_URL ?>/admin/stock.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Stats Row -->
    <?php
    $total_stock   = array_sum(array_column($products, 'stock'));
    $total_batches = count(array_filter($batches_all, fn($b) => $b['quantity_remaining'] > 0));
    $low_stock     = count(array_filter($products, fn($p) => $p['stock'] > 0 && $p['stock'] <= 10));
    $out_of_stock  = count(array_filter($products, fn($p) => $p['stock'] == 0));
    ?>
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="bg-white border rounded-3 p-3 text-center">
                <div style="font-size:1.8rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:var(--primary)"><?= number_format($total_stock) ?></div>
                <div class="text-muted small">Total Unit Stok</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="bg-white border rounded-3 p-3 text-center">
                <div style="font-size:1.8rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:var(--accent)"><?= $total_batches ?></div>
                <div class="text-muted small">Batch Aktif</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="bg-white border rounded-3 p-3 text-center">
                <div style="font-size:1.8rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:#856404"><?= $low_stock ?></div>
                <div class="text-muted small">Stok Menipis (≤10)</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="bg-white border rounded-3 p-3 text-center">
                <div style="font-size:1.8rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:#842029"><?= $out_of_stock ?></div>
                <div class="text-muted small">Stok Habis</div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-4" id="stockTabs">
        <li class="nav-item">
            <a class="nav-link <?= in_array($filter_type,['all','summary'])?'active':'' ?>" href="#tab-summary" data-bs-toggle="tab">
                <i class="bi bi-bar-chart me-1"></i>Ringkasan FIFO
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $filter_type==='batches'?'active':'' ?>" href="#tab-batches" data-bs-toggle="tab">
                <i class="bi bi-box-arrow-in-down me-1"></i>Batch Masuk
                <span class="badge ms-1" style="background:var(--blush);color:var(--primary)"><?= count($batches_all) ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $filter_type==='deductions'?'active':'' ?>" href="#tab-deductions" data-bs-toggle="tab">
                <i class="bi bi-box-arrow-up me-1"></i>Riwayat Keluar
                <span class="badge ms-1" style="background:var(--blush);color:var(--primary)"><?= count($deductions) ?></span>
            </a>
        </li>
    </ul>

    <div class="tab-content">

        <!-- TAB 1: FIFO SUMMARY -->
        <div class="tab-pane fade <?= in_array($filter_type,['all','summary'])?'show active':'' ?>" id="tab-summary">
            <div class="bg-white border rounded-3">
                <div class="table-responsive">
                    <table class="table mb-0" style="font-size:0.87rem">
                        <thead style="background:var(--cream)">
                            <tr>
                                <th class="py-3 px-4 border-0">Produk</th>
                                <th class="py-3 px-4 border-0 text-center">Stok Saat Ini</th>
                                <th class="py-3 px-4 border-0 text-center">Batch Aktif</th>
                                <th class="py-3 px-4 border-0">Batch Terlama Masuk</th>
                                <th class="py-3 px-4 border-0">Rata-rata HPP</th>
                                <th class="py-3 px-4 border-0">Status</th>
                                <th class="py-3 px-4 border-0">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($fifo_summary as $fs): ?>
                        <?php
                            $stock = (int)$fs['current_stock'];
                            if ($stock == 0) { $stbg='#f8d7da'; $stfg='#842029'; $stlabel='Habis'; }
                            elseif ($stock <= 10) { $stbg='#fff3cd'; $stfg='#856404'; $stlabel='Menipis'; }
                            else { $stbg='#d1e7dd'; $stfg='#0a3622'; $stlabel='Aman'; }
                        ?>
                        <tr style="border-top:1px solid var(--border)">
                            <td class="py-3 px-4">
                                <div class="fw-semibold" style="color:var(--primary)"><?= sanitize($fs['name']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem">SKU: AZR-<?= str_pad($fs['id'],4,'0',STR_PAD_LEFT) ?></div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="badge" style="background:<?= $stbg ?>;color:<?= $stfg ?>;font-size:0.88rem;padding:0.35em 0.75em"><?= $stock ?></span>
                            </td>
                            <td class="py-3 px-4 text-center text-muted"><?= (int)$fs['active_batches'] ?></td>
                            <td class="py-3 px-4">
                                <?php if ($fs['oldest_batch_date']): ?>
                                <span style="color:var(--accent);font-size:0.85rem">
                                    <i class="bi bi-clock me-1"></i><?= date('d/m/Y', strtotime($fs['oldest_batch_date'])) ?>
                                </span>
                                <?php else: ?>
                                <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4">
                                <?php if ($fs['avg_cost'] > 0): ?>
                                <div class="fw-semibold"><?= formatPrice($fs['avg_cost']) ?></div>
                                <?php if ($fs['min_cost'] != $fs['max_cost']): ?>
                                <div class="text-muted" style="font-size:0.75rem"><?= formatPrice($fs['min_cost']) ?> – <?= formatPrice($fs['max_cost']) ?></div>
                                <?php endif; ?>
                                <?php else: ?>
                                <span class="text-muted">Tidak dicatat</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="badge" style="background:<?= $stbg ?>;color:<?= $stfg ?>"><?= $stlabel ?></span>
                            </td>
                            <td class="py-3 px-4">
                                <a href="?product=<?= $fs['id'] ?>&type=batches" class="btn btn-sm btn-outline-secondary">Detail Batch</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: BATCH MASUK -->
        <div class="tab-pane fade <?= $filter_type==='batches'?'show active':'' ?>" id="tab-batches">
            <div class="bg-white border rounded-3">
                <div class="table-responsive">
                    <table class="table mb-0" style="font-size:0.87rem">
                        <thead style="background:var(--cream)">
                            <tr>
                                <th class="py-3 px-4 border-0">#</th>
                                <th class="py-3 px-4 border-0">Produk</th>
                                <th class="py-3 px-4 border-0 text-center">Qty Masuk</th>
                                <th class="py-3 px-4 border-0 text-center">Sisa</th>
                                <th class="py-3 px-4 border-0">Harga Modal</th>
                                <th class="py-3 px-4 border-0">Tanggal Masuk</th>
                                <th class="py-3 px-4 border-0">Catatan</th>
                                <th class="py-3 px-4 border-0">Status FIFO</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($batches_all)): ?>
                        <tr><td colspan="8" class="text-center py-5 text-muted">Belum ada batch stok tercatat.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($batches_all as $i => $b): ?>
                        <?php
                            $used = $b['quantity_in'] - $b['quantity_remaining'];
                            $pct  = $b['quantity_in'] > 0 ? round($used / $b['quantity_in'] * 100) : 0;
                            if ($b['quantity_remaining'] == 0) { $bstatus='Habis terpakai'; $bclr='#f8d7da'; $bfg='#842029'; }
                            elseif ($b['quantity_remaining'] < $b['quantity_in']) { $bstatus='Sebagian terpakai'; $bclr='#fff3cd'; $bfg='#856404'; }
                            else { $bstatus='Antri (belum terpakai)'; $bclr='#d1e7dd'; $bfg='#0a3622'; }
                        ?>
                        <tr style="border-top:1px solid var(--border);<?= $b['quantity_remaining']==0?'opacity:0.55':'' ?>">
                            <td class="py-3 px-4 text-muted"><?= $b['id'] ?></td>
                            <td class="py-3 px-4">
                                <div class="fw-semibold" style="color:var(--primary)"><?= sanitize($b['product_name']) ?></div>
                            </td>
                            <td class="py-3 px-4 text-center fw-semibold"><?= $b['quantity_in'] ?></td>
                            <td class="py-3 px-4 text-center">
                                <span class="fw-bold" style="color:<?= $b['quantity_remaining']>0?'var(--secondary)':'var(--text-muted)' ?>"><?= $b['quantity_remaining'] ?></span>
                                <div style="height:4px;background:#eee;border-radius:2px;width:60px;margin:4px auto 0">
                                    <div style="height:4px;background:var(--accent);border-radius:2px;width:<?= $pct ?>%"></div>
                                </div>
                                <div class="text-muted" style="font-size:0.7rem"><?= $pct ?>% terpakai</div>
                            </td>
                            <td class="py-3 px-4">
                                <?php if ($b['cost_price'] > 0): ?>
                                <span class="fw-semibold"><?= formatPrice($b['cost_price']) ?></span>
                                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-muted"><?= date('d/m/Y', strtotime($b['received_at'])) ?></td>
                            <td class="py-3 px-4 text-muted" style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                <?= $b['notes'] ? sanitize($b['notes']) : '—' ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="badge" style="background:<?= $bclr ?>;color:<?= $bfg ?>;font-size:0.75rem"><?= $bstatus ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: RIWAYAT KELUAR -->
        <div class="tab-pane fade <?= $filter_type==='deductions'?'show active':'' ?>" id="tab-deductions">
            <div class="bg-white border rounded-3">
                <div class="table-responsive">
                    <table class="table mb-0" style="font-size:0.87rem">
                        <thead style="background:var(--cream)">
                            <tr>
                                <th class="py-3 px-4 border-0">#</th>
                                <th class="py-3 px-4 border-0">Produk</th>
                                <th class="py-3 px-4 border-0 text-center">Qty Keluar</th>
                                <th class="py-3 px-4 border-0">Alasan / Keterangan</th>
                                <th class="py-3 px-4 border-0">Tanggal & Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($deductions)): ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">Belum ada riwayat pengurangan stok manual.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($deductions as $d): ?>
                        <tr style="border-top:1px solid var(--border)">
                            <td class="py-3 px-4 text-muted"><?= $d['id'] ?></td>
                            <td class="py-3 px-4 fw-semibold" style="color:var(--primary)"><?= sanitize($d['product_name']) ?></td>
                            <td class="py-3 px-4 text-center">
                                <span class="badge" style="background:#f8d7da;color:#842029;font-size:0.88rem;padding:0.35em 0.75em">-<?= $d['quantity_out'] ?></span>
                            </td>
                            <td class="py-3 px-4 text-muted"><?= $d['reason'] ?: '—' ?></td>
                            <td class="py-3 px-4 text-muted"><?= date('d/m/Y H:i', strtotime($d['deducted_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Tambah Batch Masuk -->
<div class="modal fade" id="modalAddBatch" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header" style="background:var(--primary);color:white">
                <h5 class="modal-title" style="font-family:'Cormorant Garamond',serif">
                    <i class="bi bi-box-arrow-in-down me-2"></i>Terima Stok Masuk (Batch Baru)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= APP_URL ?>/admin/stock.php">
                <input type="hidden" name="action" value="add_batch">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Produk *</label>
                        <select class="form-select" name="product_id" required>
                            <option value="">-- Pilih Produk --</option>
                            <?php foreach ($products as $pr): ?>
                            <option value="<?= $pr['id'] ?>"><?= sanitize($pr['name']) ?> (Stok: <?= $pr['stock'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Jumlah (Unit) *</label>
                            <input type="number" class="form-control" name="quantity" min="1" required placeholder="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Harga Modal/Unit (Rp)</label>
                            <input type="number" class="form-control" name="cost_price" min="0" step="100" placeholder="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal Diterima</label>
                        <input type="date" class="form-control" name="received_at" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catatan (opsional)</label>
                        <input type="text" class="form-control" name="notes" placeholder="cth: Restock dari supplier A, Batch Lebaran 2025...">
                    </div>
                    <div class="p-3 rounded-3" style="background:var(--cream);border:1px solid var(--border)">
                        <div class="d-flex gap-2 align-items-start">
                            <i class="bi bi-info-circle text-muted mt-1"></i>
                            <small class="text-muted">Stok ini akan ditempatkan di antrian FIFO. Batch yang masuk lebih dulu akan dikeluarkan lebih dulu saat ada penjualan atau pengurangan.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn" style="background:var(--primary);color:var(--accent-light)">
                        <i class="bi bi-check-lg me-1"></i>Simpan Batch
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Koreksi/Deduct Stok -->
<div class="modal fade" id="modalDeduct" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header" style="background:#6c3424;color:white">
                <h5 class="modal-title" style="font-family:'Cormorant Garamond',serif">
                    <i class="bi bi-box-arrow-up me-2"></i>Koreksi / Keluarkan Stok (FIFO)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= APP_URL ?>/admin/stock.php">
                <input type="hidden" name="action" value="deduct">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Produk *</label>
                        <select class="form-select" name="product_id" required>
                            <option value="">-- Pilih Produk --</option>
                            <?php foreach ($products as $pr): ?>
                            <option value="<?= $pr['id'] ?>"><?= sanitize($pr['name']) ?> (Stok: <?= $pr['stock'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jumlah Dikeluarkan *</label>
                        <input type="number" class="form-control" name="qty_out" min="1" required placeholder="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alasan Pengurangan</label>
                        <select class="form-select" name="reason">
                            <option value="Koreksi stok (selisih fisik)">Koreksi stok (selisih fisik)</option>
                            <option value="Produk rusak / cacat">Produk rusak / cacat</option>
                            <option value="Retur ke supplier">Retur ke supplier</option>
                            <option value="Sampel / tester">Sampel / tester</option>
                            <option value="Penjualan manual (offline)">Penjualan manual (offline)</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="p-3 rounded-3" style="background:#fff3cd;border:1px solid #ffc107">
                        <div class="d-flex gap-2 align-items-start">
                            <i class="bi bi-exclamation-triangle text-warning mt-1"></i>
                            <small class="text-muted">Pengurangan akan dilakukan menggunakan metode <strong>FIFO</strong> — batch yang masuk paling awal akan dikurangi terlebih dahulu.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn" style="background:#842029;color:white">
                        <i class="bi bi-dash-circle me-1"></i>Kurangi Stok
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Auto-activate tab from URL param
const urlParams = new URLSearchParams(window.location.search);
const typeParam = urlParams.get('type');
if (typeParam === 'batches') {
    document.querySelector('[href="#tab-batches"]').click();
} else if (typeParam === 'deductions') {
    document.querySelector('[href="#tab-deductions"]').click();
}
</script>

<?php include 'admin-footer.php'; ?>
