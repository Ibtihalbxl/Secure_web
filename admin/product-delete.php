<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}
verify_csrf();
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('Article invalide.');
    redirect('products.php');
}
$product = $pdo->prepare('SELECT id FROM products WHERE id=?');
$product->execute([$id]);
if (!$product->fetchColumn()) {
    set_flash('Article introuvable.');
    redirect('products.php');
}
$references = $pdo->prepare('SELECT (SELECT COUNT(*) FROM order_items WHERE product_id=?) + (SELECT COUNT(*) FROM stock_movements WHERE product_id=?)');
$references->execute([$id, $id]);
if ((int)$references->fetchColumn() > 0) {
    set_flash('Cet article est lié à des commandes ou à l’historique du stock. Archive-le pour conserver ces données.');
    redirect('products.php');
}
$delete = $pdo->prepare('DELETE FROM products WHERE id=?');
$delete->execute([$id]);
log_event($pdo, (int)current_user()['id'], 'product_deleted');
set_flash('Article supprimé du catalogue.');
redirect('products.php');
