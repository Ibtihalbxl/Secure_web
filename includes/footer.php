</main>
<?php if (!is_admin()): ?>
<div class="cart-backdrop" data-cart-close aria-hidden="true"></div>
<aside class="cart-drawer" id="cartDrawer" role="dialog" aria-modal="true" aria-labelledby="cartDrawerTitle" aria-hidden="true" inert>
  <header class="cart-drawer-header">
    <div><span class="eyebrow">VOTRE SÉLECTION</span><h2 id="cartDrawerTitle">Mon panier <span class="cart-count"><?= cart_count() ?></span></h2></div>
    <button type="button" class="cart-drawer-close" data-cart-close aria-label="Fermer le panier">×</button>
  </header>
  <?php if ($cartPreviewItems): ?>
  <div class="cart-drawer-items">
    <?php foreach ($cartPreviewItems as $cartItem): ?>
    <article class="cart-drawer-item">
      <?php $cartPhoto=product_image_url($cartItem['image']??null,(string)$cartItem['name'],$basePath??''); if($cartPhoto): ?><img src="<?= e($cartPhoto) ?>" alt="<?= e($cartItem['name']) ?>" loading="lazy"><?php else: ?><div class="cart-item-placeholder">AUTO</div><?php endif; ?>
      <div class="cart-drawer-copy"><h3><?= e($cartItem['name']) ?></h3><p><?= (int)$cartItem['quantity'] ?> × <?= number_format((float)$cartItem['price'],2,',',' ') ?> MAD</p></div>
      <strong><?= number_format((float)$cartItem['subtotal'],2,',',' ') ?> MAD</strong>
    </article>
    <?php endforeach; ?>
  </div>
  <footer class="cart-drawer-footer">
    <div class="cart-drawer-total"><span>Sous-total</span><strong><?= number_format($cartPreviewTotal,2,',',' ') ?> MAD</strong></div>
    <p>Les frais de livraison seront calculés à la commande.</p>
    <a class="button cart-drawer-primary" href="<?= e($basePath ?? '') ?>pages/checkout.php">Valider la commande</a>
    <a class="cart-drawer-secondary" href="<?= e($basePath ?? '') ?>pages/cart.php">Voir le panier complet</a>
  </footer>
  <?php else: ?>
  <div class="cart-drawer-empty"><span aria-hidden="true">🛒</span><h3>Votre panier est vide</h3><p>Ajoutez un article et il apparaîtra ici.</p><a class="button" href="<?= e($basePath ?? '') ?>pages/products.php">Découvrir la boutique</a></div>
  <?php endif; ?>
</aside>
<?php endif; ?>
<button type="button" class="theme-toggle" id="themeToggle" aria-label="Activer le thème clair" title="Changer de thème">☀</button><footer class="footer"><div class="container footer-grid"><div><a class="logo" href="<?= e($basePath ?? '') ?>index.php">Auto<span>Boutique</span></a><p>Les accessoires qui donnent du caractère à votre conduite.</p></div><div><strong>Explorer</strong><a href="<?= e($basePath ?? '') ?>pages/products.php">Tous les produits</a><a href="<?= e($basePath ?? '') ?>pages/account.php">Suivre mes commandes</a></div><div><strong>Service client</strong><span>Assistance & informations</span><span>Contact : support@autoboutique.local</span></div></div><p class="copyright">&copy; <?= date('Y') ?> AutoBoutique — Your Car, Your Style.</p></footer><script src="<?= e($basePath ?? '') ?>assets/js/store.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/store.js') ?>" defer></script></body></html>
