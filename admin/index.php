<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Centre de pilotage | AutoBoutique';
$basePath = '../';
$stats = ['products'=>0,'customers'=>0,'orders'=>0,'revenue'=>0.0,'low_stock'=>0,'in_transit'=>0,'delivered'=>0];
$recent = $lowProducts = $monthly = [];
$dashboardError = '';
try {
    $stats = [
        'products' => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE active=1')->fetchColumn(),
        'customers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
        'orders' => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
        'revenue' => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('cancelled')")->fetchColumn(),
        'low_stock' => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE active=1 AND stock <= 5')->fetchColumn(),
        'in_transit' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE delivery_status='in_transit'")->fetchColumn(),
        'delivered' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE delivery_status='delivered'")->fetchColumn(),
    ];
    $recent = $pdo->query('SELECT o.id,o.total,o.created_at,o.delivery_status,u.name FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC LIMIT 7')->fetchAll();
    $lowProducts = $pdo->query('SELECT id,name,stock FROM products WHERE active=1 AND stock <= 5 ORDER BY stock ASC LIMIT 6')->fetchAll();
    $monthly = $pdo->query("SELECT DATE_FORMAT(created_at,'%b') label, SUM(total) total FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) AND status <> 'cancelled' GROUP BY YEAR(created_at),MONTH(created_at),DATE_FORMAT(created_at,'%b') ORDER BY YEAR(MIN(created_at)),MONTH(MIN(created_at))")->fetchAll();
} catch (PDOException $exception) {
    error_log('AutoBoutique admin dashboard query failed: ' . $exception->getMessage());
    $dashboardError = 'Le schéma de la base doit être mis à jour. Vérifie les migrations indiquées dans README.md, puis recharge cette page.';
}
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="assets/css/admin.css">
<div class="admin-shell">
  <aside class="admin-sidebar">
    <a class="admin-brand" href="index.php"><span class="brand-mark">A</span><span>Auto<span class="gold">Boutique</span><small>CONTROL CENTER</small></span></a>
    <div class="side-label">ESPACE ADMIN</div>
    <a class="side-link active" href="index.php">▦ <span>Vue d'ensemble</span></a>
    <a class="side-link" href="inventory.php">▤ <span>Inventaire</span><b><?= $stats['low_stock'] ?></b></a>
    <a class="side-link" href="deliveries.php">⇢ <span>Livraisons</span><b><?= $stats['in_transit'] ?></b></a>
    <a class="side-link" href="deliveries.php">▣ <span>Commandes</span></a>
    <a class="side-link" href="products.php">◈ <span>Articles</span></a>
    <a class="side-link" href="customers.php">♙ <span>Clients</span></a>
    <div class="sidebar-bottom"><a class="side-link" href="../index.php">↗ <span>Voir la boutique</span></a></div>
  </aside>
  <section class="admin-main">
    <header class="admin-topbar"><div><span class="eyebrow">CENTRE DE PILOTAGE · ADMINISTRATION</span><h1>Vue d'ensemble</h1></div><div class="admin-profile"><span class="avatar">AD</span><span><strong><?= e(current_user()['name']) ?></strong><small>Administrateur</small></span></div></header>
    <?php if ($dashboardError): ?><div class="admin-notice admin-notice-error" role="alert"><?= e($dashboardError) ?></div><?php endif; ?>
    <div class="welcome-banner"><div><span class="banner-tag">AUTOBOUTIQUE / ANALYTICS</span><h2>Bonjour, <?= e(current_user()['name']) ?> 👋</h2><p>Voici ce qui se passe dans votre boutique aujourd'hui.</p></div><a href="inventory.php" class="primary-action">Gérer l'inventaire <span>→</span></a></div>
    <div class="metric-grid">
      <article class="metric-card"><div class="metric-head"><span>Chiffre d'affaires</span><i>↗</i></div><strong><?= number_format($stats['revenue'],2,',',' ') ?> <small>MAD</small></strong><p>Commandes non annulées</p></article>
      <article class="metric-card"><div class="metric-head"><span>Commandes</span><i>▣</i></div><strong><?= number_format($stats['orders']) ?></strong><p>Total des commandes</p></article>
      <article class="metric-card"><div class="metric-head"><span>Produits actifs</span><i>◈</i></div><strong><?= number_format($stats['products']) ?></strong><p>Références catalogue</p></article>
      <article class="metric-card <?= $stats['low_stock'] ? 'metric-warning' : '' ?>"><div class="metric-head"><span>Alertes de stock</span><i>!</i></div><strong><?= number_format($stats['low_stock']) ?></strong><p>5 unités ou moins</p></article>
    </div>
    <div class="dashboard-grid">
      <article class="panel chart-panel"><div class="panel-title"><div><h3>Activité commerciale</h3><p>Chiffre d'affaires des derniers mois</p></div><span class="panel-chip">MAD</span></div><canvas id="salesChart" height="115"></canvas></article>
      <article class="panel delivery-panel"><div class="panel-title"><div><h3>Suivi logistique</h3><p>État des expéditions</p></div><a href="deliveries.php">Détails →</a></div><div class="delivery-stat"><span class="delivery-icon amber">⇢</span><div><strong><?= $stats['in_transit'] ?></strong><small>En cours de livraison</small></div></div><div class="delivery-stat"><span class="delivery-icon green">✓</span><div><strong><?= $stats['delivered'] ?></strong><small>Livrées</small></div></div><a class="text-action" href="deliveries.php">Ouvrir le suivi des livraisons →</a></article>
    </div>
    <div class="dashboard-grid lower-grid">
      <article class="panel"><div class="panel-title"><div><h3>Commandes récentes</h3><p>Les dernières activités clients</p></div><a href="deliveries.php">Tout voir →</a></div><div class="table-wrap"><table class="modern-table"><thead><tr><th>Commande</th><th>Client</th><th>Date</th><th>Montant</th><th>Livraison</th></tr></thead><tbody>
      <?php if (!$recent): ?><tr><td colspan="5" class="empty-state">Aucune commande pour le moment.</td></tr><?php endif; ?>
      <?php foreach ($recent as $o): ?><tr><td><a href="order.php?id=<?= (int)$o['id'] ?>"><strong>#<?= (int)$o['id'] ?></strong></a></td><td><?= e($o['name']) ?></td><td><?= date('d/m/Y',strtotime($o['created_at'])) ?></td><td><?= number_format((float)$o['total'],2,',',' ') ?> MAD</td><td><span class="status status-<?= e($o['delivery_status']) ?>"><?= e(delivery_label($o['delivery_status'])) ?></span></td></tr><?php endforeach; ?>
      </tbody></table></div></article>
      <article class="panel"><div class="panel-title"><div><h3>Stock à surveiller</h3><p>Réapprovisionnement recommandé</p></div><a href="inventory.php">Inventaire →</a></div>
      <?php if (!$lowProducts): ?><p class="empty-state">Aucune alerte. Les stocks sont corrects.</p><?php endif; ?>
      <?php foreach ($lowProducts as $p): ?><div class="stock-alert"><div><strong><?= e($p['name']) ?></strong><small>Référence #<?= (int)$p['id'] ?></small></div><span class="stock-count <?= $p['stock']===0?'zero':'' ?>"><?= (int)$p['stock'] ?> restant(s)</span></div><?php endforeach; ?>
      </article>
    </div>
  </section>
</div>
<script>window.salesLabels = <?= json_encode(array_column($monthly,'label'),JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>; window.salesValues = <?= json_encode(array_map('floatval',array_column($monthly,'total'))) ?>;</script>
<script src="assets/js/admin-dashboard.js" defer></script>
<?php
// Fonction locale de présentation des statuts.
function delivery_label(string $status): string {
 return ['pending'=>'À traiter','preparing'=>'Préparation','in_transit'=>'En livraison','delivered'=>'Livrée','cancelled'=>'Annulée'][$status] ?? $status;
}
require __DIR__ . '/../includes/footer.php';
?>
