<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Manajemen Pesanan';

$status = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['q'] ?? '');
$where  = ["1=1"];
$params = [];
if ($status) { $where[] = "o.order_status=?"; $params[] = $status; }
if ($search) { $where[] = "(o.order_number LIKE ? OR o.name LIKE ? OR o.email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereSQL = implode(' AND ', $where);

$orders = $db->prepare("SELECT o.*, COUNT(oi.id) as item_count FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id WHERE $whereSQL GROUP BY o.id ORDER BY o.created_at DESC LIMIT 100");
$orders->execute($params);
$orders = $orders->fetchAll();

include 'admin-header.php';
?>
<div class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Pesanan</h4>
            <p class="text-muted small mb-0"><?= count($orders) ?> pesanan</p>
        </div>
    </div>

    <!-- Filter -->
    <div class="bg-white border rounded-3 p-3 mb-4">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5"><input type="text" class="form-control" name="q" placeholder="Cari no. pesanan, nama, email..." value="<?= $search ?>"></div>
            <div class="col-md-4">
                <select class="form-select" name="status">
                    <option value="">Semua Status</option>
                    <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn flex-fill" style="background:var(--primary);color:var(--accent-light)">Filter</button>
                <a href="<?= APP_URL ?>/admin/orders.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white border rounded-3">
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:0.88rem">
                <thead style="background:var(--cream)">
                    <tr>
                        <th class="py-3 px-4 border-0">No. Pesanan</th>
                        <th class="py-3 px-4 border-0">Pelanggan</th>
                        <th class="py-3 px-4 border-0">Produk</th>
                        <th class="py-3 px-4 border-0">Total</th>
                        <th class="py-3 px-4 border-0">Pembayaran</th>
                        <th class="py-3 px-4 border-0">Status</th>
                        <th class="py-3 px-4 border-0">Tanggal</th>
                        <th class="py-3 px-4 border-0">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($orders)): ?>
                <tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada pesanan ditemukan.</td></tr>
                <?php endif; ?>
                <?php foreach ($orders as $o): ?>
                <tr style="border-top:1px solid var(--border)">
                    <td class="py-3 px-4"><strong style="color:var(--primary)"><?= $o['order_number'] ?></strong></td>
                    <td class="py-3 px-4">
                        <div class="fw-semibold"><?= sanitize($o['name']) ?></div>
                        <div class="text-muted" style="font-size:0.78rem"><?= sanitize($o['email']) ?></div>
                    </td>
                    <td class="py-3 px-4 text-muted"><?= $o['item_count'] ?> item</td>
                    <td class="py-3 px-4 fw-bold"><?= formatPrice($o['total']) ?></td>
                    <td class="py-3 px-4">
                        <span class="badge" style="background:<?= $o['payment_status']==='paid'?'#d1e7dd':($o['payment_status']==='failed'?'#f8d7da':'#fff3cd') ?>;color:<?= $o['payment_status']==='paid'?'#0a3622':($o['payment_status']==='failed'?'#842029':'#856404') ?>"><?= ucfirst($o['payment_status']) ?></span>
                    </td>
                    <td class="py-3 px-4"><span class="status-badge status-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
                    <td class="py-3 px-4 text-muted"><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
                    <td class="py-3 px-4"><a href="<?= APP_URL ?>/admin/order-edit.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'admin-footer.php'; ?>
