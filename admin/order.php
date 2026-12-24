<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Détail de commande | AutoBoutique';
$basePath = '../';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare('SELECT o.*,u.name customer_name,u.email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?');
$stmt->execute([$id ?: 0]);
$order = $stmt->fetch();
if (!$order) { http_response_code(404); echo '<section class="section"><h1>Commande introuvable</h1><a href="deliveries.php">Retour aux commandes</a></section>'; require __DIR__ . '/../includes/footer.php'; exit; }
$items = $pdo->prepare('SELECT oi.quantity,oi.unit_price,p.name FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');
$items->execute([$order['id']]);
$items = $items->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="assets/css/admin.css">
<div class="admin-shell"><aside class="admin-sidebar"><a class="admin-brand" href="index.php"><span class="brand-mark">A</span><span>Auto<span class="gold">Boutique</span><small>CONTROL CENTER</small></span></a><div class="side-label">ESPACE ADMIN</div><a class="side-link" href="index.php">▦ <span>Vue d'ensemble</span></a><a class="side-link active" href="deliveries.php">▣ <span>Commandes</span></a><a class="side-link" href="inventory.php">▤ <span>Stocks</span></a><a class="side-link" href="products.php">◈ <span>Articles</span></a><div class="sidebar-bottom"><a class="side-link" href="../index.php">↗ <span>Voir la boutique</span></a></div></aside>
<section class="admin-main"><header class="admin-topbar"><div><span class="eyebrow">DÉTAIL DE COMMANDE</span><h1>Commande #<?= (int)$order['id'] ?></h1></div><a class="small-action" href="deliveries.php">← Retour aux commandes</a></header>
<div class="dashboard-grid"><article class="panel"><div class="panel-title"><div><h3>Client et livraison</h3><p>Passée le <?= date('d/m/Y à H:i',strtotime($order['created_at'])) ?></p></div></div><p><strong><?= e($order['customer_name']) ?></strong><br><?= e($order['email']) ?></p><p><?= e($order['delivery_phone']??'') ?></p><p><?= e($order['delivery_address']??'') ?><br><?= e($order['delivery_city']??'') ?></p><p>Suivi : <strong><?= e($order['tracking_code']?:'Non renseigné') ?></strong></p><p>Livraison : <strong><?= e($order['delivery_status']??'pending') ?></strong></p><a class="primary-action" href="deliveries.php?status=<?= e($order['delivery_status']??'pending') ?>">Modifier le suivi</a></article>
<article class="panel"><div class="panel-title"><div><h3>Articles commandés</h3><p>Montants enregistrés au moment de l'achat</p></div></div><div class="table-wrap"><table class="modern-table"><thead><tr><th>Article</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead><tbody><?php foreach($items as $item): ?><tr><td><?= e($item['name']) ?></td><td><?= (int)$item['quantity'] ?></td><td><?= number_format((float)$item['unit_price'],2,',',' ') ?> MAD</td><td><?= number_format((float)$item['unit_price']*(int)$item['quantity'],2,',',' ') ?> MAD</td></tr><?php endforeach; ?><tr><td colspan="3"><strong>Total commande</strong></td><td><strong><?= number_format((float)$order['total'],2,',',' ') ?> MAD</strong></td></tr></tbody></table></div></article></div>
</section></div><?php require __DIR__ . '/../includes/footer.php'; ?>
