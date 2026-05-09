<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect('/login.php');
$db = getDB();
$pageTitle = 'Detail Pesanan';

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM orders WHERE id=?");
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { flashMessage('danger','Pesanan tidak ditemukan.'); redirect('/admin/orders.php'); }

$items = $db->prepare("SELECT oi.*, p.image FROM order_items oi LEFT JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
$items->execute([$id]);
$orderItems = $items->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderStatus   = sanitize($_POST['order_status'] ?? '');
    $paymentStatus = sanitize($_POST['payment_status'] ?? '');
    $prevStatus    = $order['order_status'];

    $db->prepare("UPDATE orders SET order_status=?, payment_status=? WHERE id=?")->execute([$orderStatus, $paymentStatus, $id]);

    // FIFO auto-deduction: saat pesanan berubah ke "processing" untuk pertama kali,
    // kurangi stok batch menggunakan urutan FIFO (batch terlama dipakai duluan)
    if ($prevStatus === 'pending' && $orderStatus === 'processing') {
        foreach ($orderItems as $item) {
            if (!$item['product_id']) continue;
            $remaining_to_deduct = (int)$item['quantity'];

            // Ambil batch terlama yang masih punya stok
            $batches = $db->prepare("SELECT * FROM stock_batches WHERE product_id=? AND quantity_remaining > 0 ORDER BY received_at ASC, id ASC");
            $batches->execute([$item['product_id']]);
            $batches = $batches->fetchAll();

            foreach ($batches as $batch) {
                if ($remaining_to_deduct <= 0) break;
                $take    = min($batch['quantity_remaining'], $remaining_to_deduct);
                $new_rem = $batch['quantity_remaining'] - $take;
                $db->prepare("UPDATE stock_batches SET quantity_remaining=? WHERE id=?")
                   ->execute([$new_rem, $batch['id']]);
                $remaining_to_deduct -= $take;
            }
            // Kurangi stok produk
            $db->prepare("UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id=?")
               ->execute([$item['quantity'], $item['product_id']]);
        }
    }

    flashMessage('success','Pesanan berhasil diperbarui!' . ($prevStatus==='pending'&&$orderStatus==='processing' ? ' Stok otomatis dikurangi (FIFO).' : ''));
    redirect('/admin/order-edit.php?id=' . $id);
}

include 'admin-header.php';
?>
<div class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0"><?= $order['order_number'] ?></h4>
            <p class="text-muted small mb-0"><?= date('d F Y, H:i', strtotime($order['created_at'])) ?></p>
        </div>
        <a href="<?= APP_URL ?>/admin/orders.php" class="btn btn-outline-secondary btn-sm">← Kembali</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <!-- Customer Info -->
            <div class="bg-white border rounded-3 p-4 mb-4">
                <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1rem">Informasi Pelanggan</h6>
                <div class="row g-3" style="font-size:0.9rem">
                    <div class="col-md-6"><span class="text-muted d-block">Nama:</span><strong><?= sanitize($order['name']) ?></strong></div>
                    <div class="col-md-6"><span class="text-muted d-block">Email:</span><strong><?= sanitize($order['email']) ?></strong></div>
                    <div class="col-md-6"><span class="text-muted d-block">No. HP:</span><strong><?= sanitize($order['phone'] ?? '-') ?></strong></div>
                    <div class="col-md-6"><span class="text-muted d-block">Pembayaran:</span><strong class="text-uppercase"><?= sanitize($order['payment_method']) ?></strong></div>
                    <div class="col-12"><span class="text-muted d-block">Alamat:</span><strong><?= sanitize($order['address']) ?>, <?= sanitize($order['city']) ?>, <?= sanitize($order['province']) ?> <?= sanitize($order['postal_code'] ?? '') ?></strong></div>
                    <?php if ($order['notes']): ?><div class="col-12"><span class="text-muted d-block">Catatan:</span><em><?= sanitize($order['notes']) ?></em></div><?php endif; ?>
                </div>
            </div>

            <!-- Order Items -->
            <div class="bg-white border rounded-3 p-4">
                <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1rem">Item Pesanan</h6>
                <?php foreach ($orderItems as $item): ?>
                <div class="d-flex gap-3 mb-3 pb-3 border-bottom align-items-center">
                    <img src="<?= getProductImage($item['image'] ?? '') ?>" style="width:56px;height:70px;object-fit:cover;border-radius:8px;background:var(--blush)" alt="">
                    <div class="flex-grow-1">
                        <div class="fw-semibold" style="color:var(--primary)"><?= sanitize($item['product_name']) ?></div>
                        <div class="text-muted small"><?= formatPrice($item['price']) ?> × <?= $item['quantity'] ?></div>
                    </div>
                    <div class="fw-bold"><?= formatPrice($item['subtotal']) ?></div>
                </div>
                <?php endforeach; ?>
                <div class="d-flex justify-content-between mt-2"><span class="text-muted">Subtotal:</span><span><?= formatPrice($order['subtotal']) ?></span></div>
                <?php if ($order['discount'] > 0): ?><div class="d-flex justify-content-between"><span class="text-muted">Diskon:</span><span style="color:var(--rose)">-<?= formatPrice($order['discount']) ?></span></div><?php endif; ?>
                <div class="d-flex justify-content-between"><span class="text-muted">Ongkos Kirim:</span><span><?= $order['shipping_cost']==0?'GRATIS':formatPrice($order['shipping_cost']) ?></span></div>
                <div class="d-flex justify-content-between pt-2 mt-2 border-top fw-bold" style="color:var(--primary)"><span>TOTAL:</span><span><?= formatPrice($order['total']) ?></span></div>
            </div>
        </div>

        <!-- Update Status -->
        <div class="col-lg-4">
            <div class="bg-white border rounded-3 p-4">
                <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Update Status</h6>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Status Pesanan</label>
                        <select class="form-select" name="order_status">
                            <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $order['order_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Status Pembayaran</label>
                        <select class="form-select" name="payment_status">
                            <?php foreach (['pending','paid','failed'] as $s): ?>
                            <option value="<?= $s ?>" <?= $order['payment_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn w-100" style="background:var(--primary);color:var(--accent-light);font-weight:600">Perbarui Status</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'admin-footer.php'; ?>
