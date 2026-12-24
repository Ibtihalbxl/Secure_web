<?php
require_once __DIR__ . '/bootstrap.php';
$cartPreviewItems = [];
$cartPreviewTotal = 0.0;
if (!is_admin() && !empty($_SESSION['cart'])) {
    $cartIds = array_values(array_filter(array_map('intval', array_keys($_SESSION['cart']))));
    if ($cartIds) {
        $cartMarks = implode(',', array_fill(0, count($cartIds), '?'));
        $cartQuery = $pdo->prepare("SELECT id,name,price,image,stock FROM products WHERE active=1 AND id IN ($cartMarks)");
        $cartQuery->execute($cartIds);
        foreach ($cartQuery->fetchAll() as $cartProduct) {
            $cartQty = min((int)($_SESSION['cart'][$cartProduct['id']] ?? 0), (int)$cartProduct['stock']);
            if ($cartQty < 1) continue;
            $cartProduct['quantity'] = $cartQty;
            $cartProduct['subtotal'] = $cartQty * (float)$cartProduct['price'];
            $cartPreviewTotal += $cartProduct['subtotal'];
            $cartPreviewItems[] = $cartProduct;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="theme-color" content="#101923">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('autoboutique-theme')||'dark'}catch(e){}</script>
<title><?= e($pageTitle ?? 'AutoBoutique') ?></title>
<link rel="stylesheet" href="<?= e($basePath ?? '') ?>assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head><body>
<header class="site-header">
<div class="service-bar"><div class="container service-inner">
<span><b>🚚</b> Livraison gratuite à partir de 500 DH</span><i></i><span><b>🎧</b> Service client 24/7</span><i></i><span><b>🔒</b> Paiement sécurisé</span>
<?php if (!is_admin()): ?><div class="service-account"><a href="<?= e($basePath ?? '') ?>pages/favorites.php" aria-label="Mes favoris">♡</a><button type="button" class="cart-open" data-cart-open aria-label="Ouvrir le panier" aria-controls="cartDrawer" aria-expanded="false">🛒 <span class="cart-count"><?= cart_count() ?></span></button></div><?php endif; ?>
</div></div>
<nav class="navbar container">
<a class="logo" href="<?= e($basePath ?? '') ?>index.php">Auto<span>Boutique</span></a>
<form class="header-search" action="<?= e($basePath ?? '') ?>pages/products.php" method="get"><input type="search" name="q" placeholder="Rechercher un produit…" aria-label="Rechercher un produit"><button aria-label="Rechercher">⌕</button></form>
<button class="menu-toggle" id="menuToggle" aria-label="Ouvrir le menu">☰</button>
<div class="nav-links" id="mainNav">
<a class="nav-home" href="<?= e($basePath ?? '') ?>index.php">⌂ Accueil</a><a href="<?= e($basePath ?? '') ?>pages/products.php#catalogue">Boutique</a>
<?php if (is_customer()): ?><a href="<?= e($basePath ?? '') ?>pages/favorites.php">Favoris</a><a href="<?= e($basePath ?? '') ?>pages/account.php">Mon espace</a><?php endif; ?>
<?php if (is_admin()): ?><span class="welcome">Admin · <?= e(current_user()['name']) ?></span><a class="admin-nav" href="<?= e($basePath ?? '') ?>admin/index.php">♜ Espace Admin</a><form class="logout-form" method="post" action="<?= e($basePath ?? '') ?>pages/logout.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="logout-button" type="submit">Déconnexion</button></form>
<?php elseif (is_customer()): ?><span class="welcome">Bonjour, <?= e(current_user()['name']) ?></span><form class="logout-form" method="post" action="<?= e($basePath ?? '') ?>pages/logout.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="logout-button" type="submit">Déconnexion</button></form>
<?php else: ?><a href="<?= e($basePath ?? '') ?>pages/login.php">Mon compte</a><a class="admin-nav" href="<?= e($basePath ?? '') ?>pages/login.php">♜ Espace Admin</a><?php endif; ?>
<?php if (!is_admin()): ?><button type="button" class="nav-cart cart-open" data-cart-open aria-controls="cartDrawer" aria-expanded="false">Panier <span class="cart-count"><?= cart_count() ?></span></button><?php endif; ?>
</div></nav></header><main class="container"><?php if ($flash=get_flash()): ?><div class="alert"><?= e($flash) ?></div><?php endif; ?>
