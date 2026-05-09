<?php
require_once 'includes/config.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$db = getDB();

function jsonResponse($success, $message, $extra = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

switch ($action) {
    case 'add':
        // WAJIB LOGIN untuk tambah ke keranjang
        if (!isLoggedIn()) {
            jsonResponse(false, 'login_required', ['redirect' => APP_URL . '/login.php']);
        }

        $productId = (int)($_POST['product_id'] ?? 0);
        $quantity  = max(1, (int)($_POST['quantity'] ?? 1));

        $stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product) jsonResponse(false, 'Produk tidak ditemukan.');
        if ($product['stock'] < $quantity) jsonResponse(false, 'Stok tidak mencukupi.');

        if (isLoggedIn()) {
            $check = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $check->execute([$_SESSION['user_id'], $productId]);
            $existing = $check->fetch();
            if ($existing) {
                $newQty = min($existing['quantity'] + $quantity, $product['stock']);
                $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$newQty, $existing['id']]);
            } else {
                $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?,?,?)")->execute([$_SESSION['user_id'], $productId, $quantity]);
            }
        }
        jsonResponse(true, 'Produk berhasil ditambahkan ke keranjang!', ['cart_count' => getCartCount()]);

    case 'increase':
    case 'decrease':
        $cartId = (int)($_POST['cart_id'] ?? 0);
        $row = $db->prepare("SELECT c.*, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = ?");
        $row->execute([$cartId]);
        $cart = $row->fetch();
        if (!$cart) jsonResponse(false, 'Item tidak ditemukan.');
        $newQty = $action === 'increase' ? $cart['quantity'] + 1 : $cart['quantity'] - 1;
        if ($newQty < 1) { $db->prepare("DELETE FROM cart WHERE id = ?")->execute([$cartId]); }
        elseif ($newQty > $cart['stock']) jsonResponse(false, 'Stok tidak mencukupi.');
        else $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$newQty, $cartId]);
        jsonResponse(true, 'Keranjang diperbarui.', ['cart_count' => getCartCount()]);

    case 'remove':
        $cartId = (int)($_POST['cart_id'] ?? 0);
        $db->prepare("DELETE FROM cart WHERE id = ?")->execute([$cartId]);
        jsonResponse(true, 'Produk dihapus dari keranjang.', ['cart_count' => getCartCount()]);

    case 'coupon':
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $stmt = $db->prepare("SELECT * FROM coupons WHERE code = ? AND status = 'active' AND (expires_at IS NULL OR expires_at >= CURDATE()) AND used < max_uses");
        $stmt->execute([$code]);
        $coupon = $stmt->fetch();
        if (!$coupon) jsonResponse(false, 'Kode kupon tidak valid atau sudah kadaluarsa.');

        // Calculate subtotal
        if (isLoggedIn()) {
            $s = $db->prepare("SELECT SUM(COALESCE(p.sale_price,p.price)*c.quantity) FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=?");
            $s->execute([$_SESSION['user_id']]);
        } else {
            $s = $db->prepare("SELECT SUM(COALESCE(p.sale_price,p.price)*c.quantity) FROM cart c JOIN products p ON c.product_id=p.id WHERE c.session_id=?");
            $s->execute([session_id()]);
        }
        $subtotal = (float)$s->fetchColumn();
        if ($subtotal < $coupon['min_purchase']) {
            jsonResponse(false, 'Min. pembelian ' . formatPrice($coupon['min_purchase']) . ' untuk kupon ini.');
        }
        $discount = $coupon['discount_type'] === 'percent'
            ? $subtotal * ($coupon['discount_value'] / 100)
            : $coupon['discount_value'];
        $_SESSION['discount']    = $discount;
        $_SESSION['coupon_code'] = $code;
        $_SESSION['coupon_id']   = $coupon['id'];
        jsonResponse(true, 'Kupon berhasil dipakai! Hemat ' . formatPrice($discount));

    default:
        jsonResponse(false, 'Aksi tidak valid.');
}
