<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (is_admin()) redirect('../admin/index.php');
$_SESSION['cart'] = $_SESSION['cart'] ?? [];
if (is_customer()) $_SESSION['cart'] = load_customer_cart($pdo, (int)current_user()['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['remove_id'])) {
        unset($_SESSION['cart'][(int)$_POST['remove_id']]);
    } else {
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        if ($action === 'add' && $id) {
            $quantityInput = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
            $quantity = max(1, min(20, $quantityInput === false || $quantityInput === null ? 1 : $quantityInput));
            $stmt = $pdo->prepare('SELECT stock FROM products WHERE id=? AND active=1');
            $stmt->execute([$id]);
            $stock = $stmt->fetchColumn();
            if ($stock !== false && (int)$stock > 0) {
                $_SESSION['cart'][$id] = min((int)$stock, (int)($_SESSION['cart'][$id] ?? 0) + $quantity);
                set_flash('Produit ajouté au panier.');
            } else set_flash('Produit indisponible.');
        } elseif ($action === 'update' && is_array($_POST['quantities'] ?? null)) {
            foreach ($_POST['quantities'] as $productId => $quantity) {
                $productId = filter_var($productId, FILTER_VALIDATE_INT);
                $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
                if (!$productId || $quantity === false || $quantity === null) continue;
                if ($quantity < 1) {
                    unset($_SESSION['cart'][$productId]);
                    continue;
                }
                $stmt = $pdo->prepare('SELECT stock FROM products WHERE id=? AND active=1');
                $stmt->execute([$productId]);
                $stock = $stmt->fetchColumn();
                if ($stock === false || (int)$stock < 1) unset($_SESSION['cart'][$productId]);
                else $_SESSION['cart'][$productId] = min($quantity, (int)$stock);
            }
        }
    }
    if (is_customer()) persist_customer_cart($pdo, (int)current_user()['id']);
    redirect('cart.php');
}

$items = [];
$total = 0.0;
if ($_SESSION['cart']) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id,name,price,stock FROM products WHERE active=1 AND id IN ($marks)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $product) {
        $quantity = min((int)$_SESSION['cart'][$product['id']], (int)$product['stock']);
        if ($quantity < 1) continue;
        $product['quantity'] = $quantity;
        $product['subtotal'] = $quantity * (float)$product['price'];
        $total += $product['subtotal'];
        $items[] = $product;
    }
}

$pageTitle = 'Mon panier';
$basePath = '../';
require __DIR__ . '/../includes/header.php';
?>
<section class="section">
  <h1>Mon panier</h1>
  <?php if (!$items): ?>
    <p>Ton panier est vide. <a href="products.php">Voir les produits</a></p>
  <?php else: ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="update">
      <table><thead><tr><th>Produit</th><th>Prix</th><th>Quantité</th><th>Sous-total</th><th></th></tr></thead><tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= e($item['name']) ?></td>
          <td><?= number_format((float)$item['price'], 2, ',', ' ') ?> MAD</td>
          <td><input type="number" min="0" max="<?= (int)$item['stock'] ?>" name="quantities[<?= (int)$item['id'] ?>]" value="<?= (int)$item['quantity'] ?>"></td>
          <td><?= number_format($item['subtotal'], 2, ',', ' ') ?> MAD</td>
          <td><button class="button secondary" name="remove_id" value="<?= (int)$item['id'] ?>">Retirer</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table>
      <p class="total">Total : <?= number_format($total, 2, ',', ' ') ?> MAD</p>
      <button class="button" type="submit">Mettre à jour</button>
      <a class="button" href="checkout.php">Valider la commande</a>
    </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
