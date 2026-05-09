<?php
require_once 'includes/config.php';
if (!isLoggedIn()) { flashMessage('warning','Login untuk menulis ulasan.'); redirect('/login.php'); }

$productId = (int)($_POST['product_id'] ?? 0);
$rating    = max(1, min(5, (int)($_POST['rating'] ?? 5)));
$comment   = sanitize($_POST['comment'] ?? '');

if (!$comment) { flashMessage('warning','Komentar tidak boleh kosong.'); redirect("/product.php?id=$productId"); }

$db = getDB();
$user = getCurrentUser();

// Check product exists
$p = $db->prepare("SELECT slug FROM products WHERE id=?");
$p->execute([$productId]);
$prod = $p->fetch();
if (!$prod) redirect('/products.php');

$db->prepare("INSERT INTO reviews (product_id, user_id, name, rating, comment) VALUES (?,?,?,?,?)")
   ->execute([$productId, $_SESSION['user_id'], $user['name'], $rating, $comment]);

flashMessage('success', 'Ulasan berhasil dikirim. Terima kasih!');
redirect('/product.php?slug=' . $prod['slug']);
