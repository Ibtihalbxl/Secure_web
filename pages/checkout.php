<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_customer();
$userId = (int)current_user()['id'];
$_SESSION['cart'] = load_customer_cart($pdo, $userId);
if (!$_SESSION['cart']) {
    set_flash('Ton panier est vide.');
    redirect('cart.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $field = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    $name = $field('delivery_name');
    $phone = $field('delivery_phone');
    $address = $field('delivery_address');
    $city = $field('delivery_city');
    $phoneDigits = preg_replace('/\D/', '', $phone);
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120
        || strlen((string)$phoneDigits) < 8 || mb_strlen($phone) > 30 || !preg_match('/^[0-9+().\s-]+$/', $phone)
        || mb_strlen($address) < 6 || mb_strlen($address) > 255 || mb_strlen($city) < 2 || mb_strlen($city) > 100) {
        $error = 'Vérifie le nom, le téléphone et l’adresse de livraison.';
    } else {
        try {
            $pdo->beginTransaction();
            $ids = array_map('intval', array_keys($_SESSION['cart']));
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id,name,price,stock FROM products WHERE active=1 AND id IN ($marks) FOR UPDATE");
            $stmt->execute($ids);
            $products = $stmt->fetchAll();
            if (count($products) !== count($ids)) throw new RuntimeException('Un produit n’est plus disponible.');

            $total = 0.0;
            foreach ($products as $product) {
                $quantity = (int)$_SESSION['cart'][$product['id']];
                if ($quantity < 1 || $quantity > (int)$product['stock']) throw new RuntimeException('Stock insuffisant pour ' . $product['name'] . '.');
                if ((float)$product['price'] <= 0) throw new RuntimeException('Le prix d’un article est invalide.');
                $total += $quantity * (float)$product['price'];
            }

            $orderStmt = $pdo->prepare("INSERT INTO orders(user_id,total,status,delivery_name,delivery_phone,delivery_address,delivery_city) VALUES(?,?,'pending',?,?,?,?)");
            $orderStmt->execute([$userId, $total, $name, $phone, $address, $city]);
            $orderId = (int)$pdo->lastInsertId();
            $itemStmt = $pdo->prepare('INSERT INTO order_items(order_id,product_id,quantity,unit_price) VALUES(?,?,?,?)');
            $stockStmt = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
            foreach ($products as $product) {
                $quantity = (int)$_SESSION['cart'][$product['id']];
                $itemStmt->execute([$orderId, $product['id'], $quantity, $product['price']]);
                $stockStmt->execute([$quantity, $product['id'], $quantity]);
                if ($stockStmt->rowCount() !== 1) throw new RuntimeException('Le stock a changé. Réessaie.');
            }
            $pdo->prepare('DELETE FROM cart WHERE user_id=?')->execute([$userId]);
            log_event($pdo, $userId, 'order_created');
            $pdo->commit();
            unset($_SESSION['cart']);
            set_flash('Commande enregistrée ! Vous pouvez suivre son avancement.');
            redirect('order.php?id=' . $orderId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'Une erreur est survenue. Réessaie.';
            if (!($exception instanceof RuntimeException)) {
                try { log_event($pdo, $userId, 'order_creation_failed'); }
                catch (Throwable $loggingError) { error_log('AutoBoutique could not record a failed order event.'); }
            }
        }
    }
}

$pageTitle = 'Finaliser ma commande';
$basePath = '../';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-panel checkout-panel">
  <span class="eyebrow">DERNIÈRE ÉTAPE</span><h1>Informations de livraison</h1>
  <p>Renseigne les informations nécessaires pour recevoir ta commande.</p>
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Nom complet<input name="delivery_name" required minlength="2" maxlength="120" value="<?= e(is_string($_POST['delivery_name'] ?? null) ? $_POST['delivery_name'] : (string)current_user()['name']) ?>"></label>
    <label>Téléphone<input name="delivery_phone" required minlength="8" maxlength="30" value="<?= e(is_string($_POST['delivery_phone'] ?? null) ? $_POST['delivery_phone'] : '') ?>" placeholder="06XXXXXXXX"></label>
    <label>Adresse complète<textarea name="delivery_address" required minlength="6" maxlength="255"><?= e(is_string($_POST['delivery_address'] ?? null) ? $_POST['delivery_address'] : '') ?></textarea></label>
    <label>Ville<input name="delivery_city" required minlength="2" maxlength="100" value="<?= e(is_string($_POST['delivery_city'] ?? null) ? $_POST['delivery_city'] : '') ?>"></label>
    <button class="button full" type="submit">Confirmer ma commande</button>
  </form>
  <p class="muted small-note">Paiement simulé à la livraison. Le prix, le stock et le total sont revérifiés côté serveur.</p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
