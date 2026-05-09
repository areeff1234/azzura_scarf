<?php
require_once 'includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Login diperlukan.']);
    exit;
}

$productId = (int)($_POST['product_id'] ?? 0);
$db = getDB();

$check = $db->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=?");
$check->execute([$_SESSION['user_id'], $productId]);
$existing = $check->fetch();

if ($existing) {
    $db->prepare("DELETE FROM wishlist WHERE id=?")->execute([$existing['id']]);
    echo json_encode(['success' => true, 'added' => false, 'message' => 'Dihapus dari wishlist.']);
} else {
    $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?,?)")->execute([$_SESSION['user_id'], $productId]);
    echo json_encode(['success' => true, 'added' => true, 'message' => 'Ditambahkan ke wishlist!']);
}
