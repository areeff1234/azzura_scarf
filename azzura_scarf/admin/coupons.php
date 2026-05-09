<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Kupon';

if (isset($_GET['delete'])) { $db->prepare("DELETE FROM coupons WHERE id=?")->execute([(int)$_GET['delete']]); flashMessage('success','Kupon dihapus.'); redirect('/admin/coupons.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code     = strtoupper(sanitize($_POST['code'] ?? ''));
    $type     = sanitize($_POST['discount_type'] ?? 'percent');
    $value    = (float)($_POST['discount_value'] ?? 0);
    $min      = (float)($_POST['min_purchase'] ?? 0);
    $maxUses  = (int)($_POST['max_uses'] ?? 100);
    $expires  = sanitize($_POST['expires_at'] ?? '');
    $status   = sanitize($_POST['status'] ?? 'active');
    $db->prepare("INSERT INTO coupons (code,discount_type,discount_value,min_purchase,max_uses,expires_at,status) VALUES (?,?,?,?,?,?,?)")
       ->execute([$code,$type,$value,$min,$maxUses,$expires?:null,$status]);
    flashMessage('success','Kupon berhasil dibuat!');
    redirect('/admin/coupons.php');
}

$coupons = $db->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
include 'admin-header.php';
?>
<div class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Kupon Diskon</h4>
        <button class="btn" style="background:var(--primary);color:var(--accent-light)" data-bs-toggle="modal" data-bs-target="#addCoupon">
            <i class="bi bi-plus-lg me-2"></i>Buat Kupon
        </button>
    </div>

    <div class="bg-white border rounded-3">
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:0.88rem">
                <thead style="background:var(--cream)">
                    <tr>
                        <th class="py-3 px-4 border-0">Kode</th>
                        <th class="py-3 px-4 border-0">Diskon</th>
                        <th class="py-3 px-4 border-0">Min. Belanja</th>
                        <th class="py-3 px-4 border-0">Penggunaan</th>
                        <th class="py-3 px-4 border-0">Berlaku s/d</th>
                        <th class="py-3 px-4 border-0">Status</th>
                        <th class="py-3 px-4 border-0">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($coupons as $c): ?>
                <tr style="border-top:1px solid var(--border)">
                    <td class="py-3 px-4"><code style="background:var(--cream);padding:0.2rem 0.6rem;border-radius:4px;font-weight:700;color:var(--primary)"><?= $c['code'] ?></code></td>
                    <td class="py-3 px-4 fw-semibold" style="color:var(--rose)"><?= $c['discount_value'] ?><?= $c['discount_type']==='percent'?'%':' Rp' ?></td>
                    <td class="py-3 px-4 text-muted"><?= $c['min_purchase'] > 0 ? formatPrice($c['min_purchase']) : '-' ?></td>
                    <td class="py-3 px-4"><span style="color:var(--secondary)"><?= $c['used'] ?></span><span class="text-muted">/<?= $c['max_uses'] ?></span></td>
                    <td class="py-3 px-4 text-muted"><?= $c['expires_at'] ? date('d M Y', strtotime($c['expires_at'])) : 'Tidak ada' ?></td>
                    <td class="py-3 px-4"><span class="status-badge status-<?= $c['status']==='active'?'shipped':'cancelled' ?>"><?= $c['status'] ?></span></td>
                    <td class="py-3 px-4"><a href="?delete=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirmDelete()">Hapus</a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="addCoupon" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header border-0"><h5 class="modal-title" style="font-family:'Cormorant Garamond',serif;color:var(--primary)">Buat Kupon Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="POST"><div class="modal-body p-4">
            <div class="row g-3">
                <div class="col-12"><label class="form-label">Kode Kupon *</label><input type="text" class="form-control text-uppercase" name="code" required placeholder="CONTOH10"></div>
                <div class="col-md-6"><label class="form-label">Tipe Diskon</label><select class="form-select" name="discount_type"><option value="percent">Persen (%)</option><option value="fixed">Nominal (Rp)</option></select></div>
                <div class="col-md-6"><label class="form-label">Nilai Diskon *</label><input type="number" class="form-control" name="discount_value" required min="1" step="0.01" placeholder="10"></div>
                <div class="col-md-6"><label class="form-label">Min. Belanja (Rp)</label><input type="number" class="form-control" name="min_purchase" min="0" value="0"></div>
                <div class="col-md-6"><label class="form-label">Maks. Penggunaan</label><input type="number" class="form-control" name="max_uses" min="1" value="100"></div>
                <div class="col-md-6"><label class="form-label">Berlaku Hingga</label><input type="date" class="form-control" name="expires_at"></div>
                <div class="col-md-6"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select></div>
            </div>
        </div>
        <div class="modal-footer border-0">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn" style="background:var(--primary);color:var(--accent-light)">Buat Kupon</button>
        </div></form>
    </div></div>
</div>
<?php include 'admin-footer.php'; ?>
