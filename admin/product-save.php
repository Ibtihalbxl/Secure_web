<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
verify_csrf();
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: null;
$field = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
$name = $field('name');
$description = $field('description');
$image = $field('image');
$price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
$stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
$category = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
$validImage = $image === '' || (filter_var($image, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($image, PHP_URL_SCHEME)), ['http','https'], true));
$categoryExists = true;
if ($category) { $checkCategory = $pdo->prepare('SELECT id FROM categories WHERE id=?'); $checkCategory->execute([$category]); $categoryExists = (bool)$checkCategory->fetchColumn(); }
if (mb_strlen($name) < 2 || mb_strlen($name) > 150 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $name . $description) || mb_strlen($description) > 10000 || mb_strlen($image) > 255 || !$validImage || $price === false || $price <= 0 || (!$id && ($stock === false || $stock < 0)) || !$categoryExists) {
    set_flash('Vérifie les informations du produit.');
    redirect('products.php');
}
if ($id) {
    $stmt = $pdo->prepare('UPDATE products SET category_id=?,name=?,description=?,image=?,price=? WHERE id=?');
    $stmt->execute([$category ?: null, $name, $description, $image ?: null, $price, $id]);
    log_event($pdo, (int)current_user()['id'], 'product_updated');
    set_flash($stmt->rowCount() ? 'Produit mis à jour.' : 'Aucune modification enregistrée.');
} else {
    $stmt = $pdo->prepare('INSERT INTO products (category_id,name,description,image,price,stock) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$category ?: null, $name, $description, $image ?: null, $price, $stock]);
    log_event($pdo, (int)current_user()['id'], 'product_created');
    set_flash('Produit ajouté au catalogue.');
}
redirect('products.php');
