<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Clients | AutoBoutique';
$basePath = '../';
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
if (mb_strlen($search) > 100) $search = mb_substr($search, 0, 100);
$editCustomer = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $edit = $pdo->prepare("SELECT id,name,username,email FROM users WHERE id=? AND role='customer'");
    $edit->execute([$editId]);
    $editCustomer = $edit->fetch() ?: null;
}
$sql = "SELECT u.id,u.name,u.username,u.email,u.created_at,COUNT(o.id) order_count,COALESCE(SUM(CASE WHEN o.status<>'cancelled' THEN o.total ELSE 0 END),0) total_spent FROM users u LEFT JOIN orders o ON o.user_id=u.id WHERE u.role='customer'";
if ($search !== '') {
    $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
    $like = '%' . $escapedSearch . '%';
    $sql .= " AND (u.name LIKE ? ESCAPE '!' OR u.username LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!')";
    $stmt = $pdo->prepare($sql . ' GROUP BY u.id,u.name,u.username,u.email,u.created_at ORDER BY u.created_at DESC');
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $pdo->query($sql . ' GROUP BY u.id,u.name,u.username,u.email,u.created_at ORDER BY u.created_at DESC');
}
$customers = $stmt->fetchAll();
log_event($pdo, (int)current_user()['id'], 'customer_list_viewed');
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="assets/css/admin.css">
<div class="admin-shell">
  <aside class="admin-sidebar">
    <a class="admin-brand" href="index.php"><span class="brand-mark">A</span><span>Auto<span class="gold">Boutique</span><small>CONTROL CENTER</small></span></a>
    <div class="side-label">ESPACE ADMIN</div>
    <a class="side-link" href="index.php">▦ <span>Vue d'ensemble</span></a>
    <a class="side-link" href="deliveries.php">▣ <span>Commandes</span></a>
    <a class="side-link" href="inventory.php">▤ <span>Stocks</span></a>
    <a class="side-link" href="products.php">◈ <span>Articles</span></a>
    <a class="side-link active" href="customers.php">♙ <span>Clients</span></a>
    <div class="sidebar-bottom"><a class="side-link" href="../index.php">↗ <span>Voir la boutique</span></a></div>
  </aside>
  <section class="admin-main">
    <header class="admin-topbar"><div><span class="eyebrow">GESTION DES COMPTES</span><h1>Clients</h1></div><div class="admin-profile"><span class="avatar">AD</span><span><strong><?= e(current_user()['name']) ?></strong><small>Administrateur</small></span></div></header>
    <?php if ($flash = get_flash()): ?><div class="admin-notice" role="status"><?= e($flash) ?></div><?php endif; ?>
    <article class="panel customer-form-panel" id="customer-form">
      <div class="panel-title"><div><h3><?= $editCustomer ? 'Modifier un client' : 'Ajouter un client' ?></h3><p><?= $editCustomer ? 'Laisse le mot de passe vide pour le conserver.' : 'Le nouveau compte sera créé avec le rôle client.' ?></p></div><?php if ($editCustomer): ?><a class="small-action" href="customers.php">Annuler</a><?php endif; ?></div>
      <form class="admin-product-form" method="post" action="customer-save.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editCustomer ? 'update' : 'create' ?>">
        <?php if ($editCustomer): ?><input type="hidden" name="customer_id" value="<?= (int)$editCustomer['id'] ?>"><?php endif; ?>
        <label>Nom complet<input name="name" maxlength="100" required value="<?= e($editCustomer['name'] ?? '') ?>"></label>
        <label>Nom d’utilisateur<input name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.-]+" required value="<?= e($editCustomer['username'] ?? '') ?>"></label>
        <label>E-mail<input type="email" name="email" maxlength="190" required value="<?= e($editCustomer['email'] ?? '') ?>"></label>
        <label><?= $editCustomer ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe' ?><input type="password" name="password" <?= $editCustomer ? '' : 'required' ?> minlength="12" maxlength="256" autocomplete="new-password"></label>
        <label><?= $editCustomer ? 'Confirmer le nouveau mot de passe' : 'Confirmer le mot de passe' ?><input type="password" name="password_confirm" <?= $editCustomer ? '' : 'required' ?> minlength="12" maxlength="256" autocomplete="new-password"></label>
        <div class="wide"><button class="primary-action" type="submit"><?= $editCustomer ? 'Enregistrer les modifications' : 'Créer le client' ?></button></div>
      </form>
    </article>
    <article class="panel" style="margin-top:18px"><div class="panel-title"><div><h3>Comptes clients</h3><p><?= count($customers) ?> résultat(s)<?= $search !== '' ? ' pour « ' . e($search) . ' »' : '' ?>. Les comptes administrateur restent séparés.</p></div>
      <form class="customer-search" method="get" action="customers.php" role="search"><label class="visually-hidden" for="customerSearch">Rechercher un client par nom, nom d’utilisateur ou e-mail</label><input class="search-input" id="customerSearch" type="search" name="q" maxlength="100" value="<?= e($search) ?>" placeholder="Nom, nom d’utilisateur ou e-mail…"><button class="small-action" type="submit">Rechercher</button><?php if ($search !== ''): ?><a class="small-action" href="customers.php">Effacer</a><?php endif; ?></form>
    </div>
      <div class="table-wrap"><table class="modern-table"><thead><tr><th>Client</th><th>Nom d’utilisateur</th><th>E-mail</th><th>Inscription</th><th>Commandes</th><th>Total commandé</th><th>Actions</th></tr></thead><tbody>
        <?php if (!$customers): ?><tr><td colspan="7" class="empty-state">Aucun client enregistré.</td></tr><?php endif; ?>
        <?php foreach ($customers as $customer): ?><tr><td><strong><?= e($customer['name']) ?></strong><small class="subline">Client #<?= (int)$customer['id'] ?></small></td><td><?= e($customer['username']) ?></td><td><?= e($customer['email']) ?></td><td><?= date('d/m/Y', strtotime($customer['created_at'])) ?></td><td><?= (int)$customer['order_count'] ?></td><td><?= number_format((float)$customer['total_spent'], 2, ',', ' ') ?> MAD</td><td class="customer-actions"><a class="small-action" href="?edit=<?= (int)$customer['id'] ?>#customer-form">Modifier</a><form method="post" action="customer-delete.php" onsubmit="return confirm('Supprimer ce compte client ?');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="customer_id" value="<?= (int)$customer['id'] ?>"><button class="small-action danger-action" type="submit">Supprimer</button></form></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </article>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
