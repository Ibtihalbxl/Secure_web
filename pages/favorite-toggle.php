<?php
require __DIR__ . '/../includes/bootstrap.php';
require_customer();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
verify_csrf();
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
if (!$id) redirect('products.php');
$check = $pdo->prepare('SELECT id FROM favorites WHERE user_id=? AND product_id=?');
$check->execute([current_user()['id'], $id]);
if ($check->fetch()) {
    $pdo->prepare('DELETE FROM favorites WHERE user_id=? AND product_id=?')->execute([current_user()['id'], $id]);
    set_flash('Produit retiré des favoris.');
} else {
    $pdo->prepare('INSERT IGNORE INTO favorites(user_id,product_id) VALUES(?,?)')->execute([current_user()['id'], $id]);
    set_flash('Produit ajouté aux favoris.');
}
$back = $_SERVER['HTTP_REFERER'] ?? '';
$path = is_string($back) ? parse_url($back, PHP_URL_PATH) : null;
$allowedPrefix = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/Autoboutique/pages/favorite-toggle.php'), '/') . '/';
if (!is_string($path) || !str_starts_with($path, $allowedPrefix)) $path = $allowedPrefix . 'products.php';
$query = is_string($back) ? parse_url($back, PHP_URL_QUERY) : null;
header('Location: ' . $path . (is_string($query) && $query !== '' ? '?' . $query : ''));
exit;
