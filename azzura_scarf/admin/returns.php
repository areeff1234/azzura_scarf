<?php
require_once '../includes/config.php';
if (!isAdmin()) { flashMessage('danger','Akses ditolak.'); redirect('/login.php'); }
$db = getDB();
$pageTitle = 'Manajemen Retur';

// Cek apakah tabel returns ada, jika belum buat otomatis
try {
    $db->query("SELECT 1 FROM returns LIMIT 1");
} catch (Exception $e) {
    $db->exec("
        CREATE TABLE IF NOT EXISTS returns (
            id INT AUTO_INCREMENT PRIMARY KEY,
            return_number VARCHAR(50) UNIQUE NOT NULL,
            order_id INT NOT NULL,
            user_id INT,
            reason TEXT NOT NULL,
            status ENUM('pending','approved','rejected','completed') DEFAULT 'pending',
            admin_notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) COMMENT 'Tabel permintaan retur dari pelanggan'
    ");
}

// Handle update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $returnId = (int)$_POST['return_id'];
    $newStatus = sanitize($_POST['status']);
    $adminNotes = sanitize($_POST['admin_notes'] ?? '');
    $validStatuses = ['pending','approved','rejected','completed'];
    if (in_array($newStatus, $validStatuses)) {
        $stmt = $db->prepare("UPDATE returns SET status=?, admin_notes=? WHERE id=?");
        $stmt->execute([$newStatus, $adminNotes, $returnId]);
        flashMessage('success', 'Status retur berhasil diperbarui.');
    }
    redirect('/admin/returns.php');
}

$statusFilter = sanitize($_GET['status'] ?? '');
$where = ["1=1"];
$params = [];
if ($statusFilter) { $where[] = "r.status=?"; $params[] = $statusFilter; }
$whereSQL = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT r.*, o.order_number, u.name as customer_name, u.email as customer_email
    FROM returns r
    LEFT JOIN orders o ON r.order_id = o.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE $whereSQL
    ORDER BY r.created_at DESC
    LIMIT 100
");
$stmt->execute($params);
$returns = $stmt->fetchAll();

$counts = $db->query("SELECT status, COUNT(*) as cnt FROM returns GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

include 'admin-header.php';

$statusColors = [
    'pending'   => ['bg'=>'#fff0f5','text'=>'#c4637a','border'=>'#f0c5d0'],
    'approved'  => ['bg'=>'#e8f5e9','text'=>'#2e7d32','border'=>'#a5d6a7'],
    'rejected'  => ['bg'=>'#fce4ec','text'=>'#b71c1c','border'=>'#f48fb1'],
    'completed' => ['bg'=>'#ede7f6','text'=>'#4527a0','border'=>'#ce93d8'],
];
$statusLabel = [
    'pending'   => 'Menunggu',
    'approved'  => 'Disetujui',
    'rejected'  => 'Ditolak',
    'completed' => 'Selesai',
];
?>

<div class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Manajemen Retur</h4>
            <p class="text-muted small mb-0">Kelola permintaan retur dari pelanggan</p>
        </div>
    </div>

    <!-- Status Summary Cards -->
    <div class="row g-3 mb-4">
        <?php
        $summaryCards = [
            ['label'=>'Menunggu',  'key'=>'pending',   'icon'=>'bi-hourglass-split', 'bg'=>'#fff0f5', 'color'=>'#c4637a'],
            ['label'=>'Disetujui', 'key'=>'approved',  'icon'=>'bi-check-circle',    'bg'=>'#e8f5e9', 'color'=>'#2e7d32'],
            ['label'=>'Ditolak',   'key'=>'rejected',  'icon'=>'bi-x-circle',        'bg'=>'#fce4ec', 'color'=>'#b71c1c'],
            ['label'=>'Selesai',   'key'=>'completed', 'icon'=>'bi-check-all',       'bg'=>'#ede7f6', 'color'=>'#4527a0'],
        ];
        foreach ($summaryCards as $card):
        $cnt = $counts[$card['key']] ?? 0;
        ?>
        <div class="col-6 col-lg-3">
            <a href="?status=<?= $card['key'] ?>" class="text-decoration-none">
                <div class="stat-card <?= $statusFilter === $card['key'] ? 'border-2' : '' ?>"
                     style="<?= $statusFilter === $card['key'] ? 'border-color:var(--primary)!important;' : '' ?>">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="stat-icon" style="background:<?= $card['bg'] ?>;color:<?= $card['color'] ?>">
                            <i class="bi <?= $card['icon'] ?>"></i>
                        </div>
                    </div>
                    <div style="font-size:1.6rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:var(--primary)"><?= $cnt ?></div>
                    <div class="text-muted small"><?= $card['label'] ?></div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Filter -->
    <div class="bg-white border rounded-3 p-3 mb-4" style="border-color:var(--border)!important">
        <div class="d-flex gap-2 flex-wrap">
            <a href="?" class="btn btn-sm <?= !$statusFilter ? 'btn-secondary' : 'btn-outline-secondary' ?>">Semua</a>
            <?php foreach ($statusLabel as $key => $lbl): ?>
            <a href="?status=<?= $key ?>" class="btn btn-sm <?= $statusFilter===$key ? 'btn-secondary' : 'btn-outline-secondary' ?>"><?= $lbl ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Returns Table -->
    <div class="bg-white border rounded-3" style="border-color:var(--border)!important">
        <?php if (empty($returns)): ?>
        <div class="text-center py-5">
            <i class="bi bi-arrow-return-left" style="font-size:3rem;color:var(--border)"></i>
            <p class="mt-3 text-muted">Tidak ada permintaan retur<?= $statusFilter ? ' dengan status ini' : '' ?>.</p>
            <?php if ($statusFilter): ?><a href="?" class="btn btn-sm btn-outline-secondary">Lihat Semua</a><?php endif; ?>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:0.88rem">
                <thead style="background:var(--blush)">
                    <tr>
                        <th class="py-3 px-4 border-0" style="color:var(--primary)">No. Retur</th>
                        <th class="py-3 px-4 border-0" style="color:var(--primary)">Pelanggan</th>
                        <th class="py-3 px-4 border-0" style="color:var(--primary)">No. Order</th>
                        <th class="py-3 px-4 border-0" style="color:var(--primary)">Alasan</th>
                        <th class="py-3 px-4 border-0" style="color:var(--primary)">Status</th>
                        <th class="py-3 px-4 border-0" style="color:var(--primary)">Tanggal</th>
                        <th class="py-3 px-4 border-0" style="color:var(--primary)">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($returns as $ret):
                    $sc = $statusColors[$ret['status']] ?? $statusColors['pending'];
                ?>
                <tr style="border-top:1px solid var(--border)">
                    <td class="py-3 px-4">
                        <strong style="color:var(--primary)"><?= sanitize($ret['return_number']) ?></strong>
                    </td>
                    <td class="py-3 px-4">
                        <div class="fw-semibold"><?= sanitize($ret['customer_name'] ?? '-') ?></div>
                        <div class="text-muted" style="font-size:0.78rem"><?= sanitize($ret['customer_email'] ?? '') ?></div>
                    </td>
                    <td class="py-3 px-4">
                        <a href="<?= APP_URL ?>/admin/order-edit.php?id=<?= $ret['order_id'] ?>" style="color:var(--accent)">
                            <?= sanitize($ret['order_number'] ?? '#'.$ret['order_id']) ?>
                        </a>
                    </td>
                    <td class="py-3 px-4" style="max-width:200px">
                        <div style="overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;font-size:0.84rem">
                            <?= sanitize($ret['reason']) ?>
                        </div>
                    </td>
                    <td class="py-3 px-4">
                        <span style="background:<?= $sc['bg'] ?>;color:<?= $sc['text'] ?>;border:1px solid <?= $sc['border'] ?>;padding:0.25rem 0.75rem;border-radius:20px;font-size:0.78rem;font-weight:600">
                            <?= $statusLabel[$ret['status']] ?? ucfirst($ret['status']) ?>
                        </span>
                    </td>
                    <td class="py-3 px-4 text-muted"><?= date('d/m/Y', strtotime($ret['created_at'])) ?></td>
                    <td class="py-3 px-4">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
                                data-bs-target="#modalRetur<?= $ret['id'] ?>">
                            Proses
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modals -->
<?php foreach ($returns as $ret): ?>
<div class="modal fade" id="modalRetur<?= $ret['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px">
            <div class="modal-header border-0 pb-0" style="background:var(--blush);border-radius:16px 16px 0 0">
                <div>
                    <h5 class="modal-title" style="font-family:'Cormorant Garamond',serif;color:var(--primary)">
                        Proses Retur <?= sanitize($ret['return_number']) ?>
                    </h5>
                    <p class="text-muted mb-0" style="font-size:0.82rem">Order: <?= sanitize($ret['order_number'] ?? '#'.$ret['order_id']) ?> — <?= sanitize($ret['customer_name'] ?? '-') ?></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 p-3 rounded" style="background:var(--cream);border:1px solid var(--border)">
                    <div class="text-muted" style="font-size:0.78rem;letter-spacing:1px;text-transform:uppercase;margin-bottom:0.25rem">Alasan Retur</div>
                    <div style="font-size:0.9rem"><?= nl2br(sanitize($ret['reason'])) ?></div>
                </div>
                <?php if ($ret['admin_notes']): ?>
                <div class="mb-3 p-3 rounded" style="background:#fffde7;border:1px solid #fff176">
                    <div class="text-muted" style="font-size:0.78rem;letter-spacing:1px;text-transform:uppercase;margin-bottom:0.25rem">Catatan Admin Sebelumnya</div>
                    <div style="font-size:0.9rem"><?= nl2br(sanitize($ret['admin_notes'])) ?></div>
                </div>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="update_status" value="1">
                    <input type="hidden" name="return_id" value="<?= $ret['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.88rem;color:var(--text-muted)">Ubah Status</label>
                        <select name="status" class="form-select" style="border-color:var(--border)">
                            <?php foreach ($statusLabel as $key => $lbl): ?>
                            <option value="<?= $key ?>" <?= $ret['status']===$key?'selected':'' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:0.88rem;color:var(--text-muted)">Catatan Admin</label>
                        <textarea name="admin_notes" class="form-control" rows="3"
                                  placeholder="Tulis catatan untuk pelanggan..." style="border-color:var(--border)"><?= sanitize($ret['admin_notes'] ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn" style="background:var(--primary);color:white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include 'admin-footer.php'; ?>
