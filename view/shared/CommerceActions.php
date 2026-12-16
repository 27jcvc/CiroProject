<?php /* Los valores por defecto a cero permiten reutilizar los botones en páginas donde el controlador
   no ha calculado ambos contadores. */
/* Accesos a favoritos y cesta. El destino de favoritos depende de si hay una cuenta identificada. */ ?>
<?php
// En la tienda se abren los paneles laterales. El área de cliente usa enlaces.
$actions = [
    ['wishlist', 'heart', 'Els meus preferits', 'favorites', $wishlistCount ?? 0],
    ['cart', 'cart', 'La meva cistella', 'cart', $cartCount ?? 0],
];
foreach ($actions as [$key, $icon, $label, $destination, $count]):
    $dialog = $key === 'wishlist' && empty($viewer['id']) ? 'auth-modal' : $key . '-drawer';
?>
    <?php if ($useDrawers): ?>
        <button type="button" class="commerce-action" id="<?= $key ?>-button"
            aria-haspopup="dialog" aria-controls="<?= $dialog ?>" aria-expanded="false">
    <?php else: ?>
        <a class="commerce-action" href="index.php?action=client&amp;client_page=<?= $destination ?>">
    <?php endif; ?>
        <img src="./public/images/site/<?= $icon ?>.svg" alt="" width="26" height="26">
        <span class="sr-only"><?= $label ?>:</span>
        <span class="commerce-count" id="<?= $key ?>-badge"><?= (int) $count ?></span>
    <?php if ($useDrawers): ?></button><?php else: ?></a><?php endif; ?>
<?php endforeach; ?>
<?php if ($useDrawers): ?>
    <p id="cart-status" class="sr-only" role="status" aria-live="polite"></p>
<?php endif; ?>
