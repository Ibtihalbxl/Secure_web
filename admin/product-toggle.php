<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
verify_csrf();
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$active = filter_input(INPUT_POST, 'active', FILTER_VALIDATE_INT);
if (!$id || !in_array($active, [0,1], true)) { set_flash('Action invalide.'); redirect('products.php'); }
$stmt = $pdo->prepare('UPDATE products SET active=? WHERE id=?');
$stmt->execute([$active, $id]);
log_event($pdo, (int)current_user()['id'], $active ? 'product_activated' : 'product_archived');
set_flash($active ? 'Article réactivé.' : 'Article archivé du catalogue.');
redirect('products.php');
