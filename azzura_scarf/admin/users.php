<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Pelanggan';

$users = $db->query("SELECT u.*, COUNT(o.id) as order_count, SUM(o.total) as total_spent FROM users u LEFT JOIN orders o ON u.id=o.user_id WHERE u.role='customer' GROUP BY u.id ORDER BY u.created_at DESC")->fetchAll();

include 'admin-header.php';
?>
<div class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Pelanggan</h4>
            <p class="text-muted small mb-0"><?= count($users) ?> pelanggan terdaftar</p>
        </div>
    </div>

    <div class="bg-white border rounded-3">
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:0.88rem">
                <thead style="background:var(--cream)">
                    <tr>
                        <th class="py-3 px-4 border-0">Pelanggan</th>
                        <th class="py-3 px-4 border-0">No. HP</th>
                        <th class="py-3 px-4 border-0">Pesanan</th>
                        <th class="py-3 px-4 border-0">Total Belanja</th>
                        <th class="py-3 px-4 border-0">Bergabung</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                <tr style="border-top:1px solid var(--border)">
                    <td class="py-3 px-4">
                        <div class="d-flex align-items-center gap-3">
                            <div style="width:36px;height:36px;background:linear-gradient(135deg,var(--secondary),var(--accent));border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:0.85rem"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                            <div>
                                <div class="fw-semibold" style="color:var(--primary)"><?= sanitize($u['name']) ?></div>
                                <div class="text-muted" style="font-size:0.78rem"><?= sanitize($u['email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="py-3 px-4 text-muted"><?= sanitize($u['phone'] ?? '-') ?></td>
                    <td class="py-3 px-4"><span class="badge" style="background:var(--blush);color:var(--secondary)"><?= $u['order_count'] ?> pesanan</span></td>
                    <td class="py-3 px-4 fw-semibold"><?= $u['total_spent'] ? formatPrice($u['total_spent']) : '-' ?></td>
                    <td class="py-3 px-4 text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'admin-footer.php'; ?>
