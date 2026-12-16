<?php
/* La función local de escape convierte también los números en texto. ENT_QUOTES permite usar el
   resultado en atributos con ambos tipos de comillas. */
// Ficha de una joya. Los atributos data-* pasan al JavaScript el ID y las acciones disponibles sin insertar código ejecutable en la plantilla.
// Reutiliza las funciones que dibujan las tarjetas de joyas y los enlaces de paginación.
require_once __DIR__ . '/ArticlesPage.php';
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$stock = (int) $product['stock'];
// Cabecera y recursos de las páginas públicas.
require __DIR__ . '/../shared/Start.php';
?>
<main id="contingut-principal" class="product-page" data-product="<?= $id ?>">
    <nav aria-label="Fil d’Ariadna"><a href="?action=home">Inici</a> / <a href="?action=shop">Botiga</a> / <?= $escape($pageTitle) ?></nav>
    <section class="product-detail">
        <div>
        <div class="product-hero">
            <div class="jewel-photo">
                <span><?= $escape($pageTitle) ?><small>Fotografia pendent</small></span>
                <?php if ($product['imatge']): ?>
                    <img src="<?= $escape($product['imatge']) ?>" alt="<?= $escape($pageTitle) ?>">
                <?php endif ?>
            </div>
            <button type="button" class="product-heart" data-wishlist-btn aria-label="Afegir a preferits" aria-pressed="false"
                <?= $loggedIn ? 'data-wishlist-id="'.$id.'"' : 'data-product-login' ?>>
                <span class="commerce-icon commerce-heart" aria-hidden="true"></span>
            </button>
        </div>
        <?php if (count($gallery)>1): ?>
            <div class="product-gallery">
                <?php foreach ($gallery as $index => $src): ?>
                    <button type="button" aria-pressed="<?= $index ? 'false' : 'true' ?>"><img src="<?= $escape($src) ?>" alt="Foto <?= $index+1 ?>"></button>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        </div>
        <div class="product-info">
<?php /* sprintf devuelve la referencia como texto. %04d convierte el ID 7 en 0007 y conserva el
   prefijo CI-. */ ?>
            <p><span class="product-tag"><?= $category ?></span> Ref. <?= sprintf('CI-%04d', $id) ?></p>
            <h1><?= $escape($pageTitle) ?></h1>
            <strong><?= \App\Helpers\Format::price($product['preu']) ?></strong>
            <p class="product-description"><?= nl2br($escape(\App\Helpers\Format::catalogText($product['cos']))) ?></p>
            <?php if ($product['diametres']): ?>
                <p>Diàmetres disponibles · <?= $escape(implode(' · ', array_map(static fn($v)=>str_replace('.', ',', $v).' mm', explode(',', $product['diametres'])))) ?></p>
                <?php if ($preferredDiameter): ?>
                    <p>La teva mida (<?= $escape(str_replace('.', ',', $preferredDiameter)) ?> mm)
                        <?= in_array((string) $preferredDiameter, explode(',', $product['diametres']), true) ? 'està disponible' : 'no està disponible' ?> per a aquest model.</p>
                <?php endif ?>
            <?php endif ?>
            <p class="product-stock"><?= $stock > 0 ? 'En estoc · '.$stock.' unitats' : 'Sense estoc' ?></p>
            <?php if (!$loggedIn): ?>
                <section class="product-access">
                    <h2>Inicia sessió per comprar</h2>
                    <p>Per afegir articles a la cistella i guardar preferits, necessites un compte.</p>
                    <div class="product-row">
                        <button class="product-action" data-product-login>Iniciar sessió</button>
                        <a class="product-action outline-action" href="?action=register">Crear compte</a>
                    </div>
                </section>
            <?php elseif ($stock > 0): ?>
                <div class="product-row">
                    <div class="product-qty">
                        <button aria-label="Menys" data-step="-1">−</button>
                        <output data-max="<?= $stock ?>">1</output>
                        <button aria-label="Més" data-step="1">+</button>
                    </div>
                    <button class="product-action" id="product-add">Afegir a la cistella</button>
                </div>
            <?php else: ?>
                <button class="product-action" disabled>Sense estoc</button>
                <a class="product-action outline-action" href="?action=contacte">Consultar disponibilitat</a>
            <?php endif ?>
            <?php if ($loggedIn): ?>
                <button class="product-action outline-action" data-wishlist-id="<?= $id ?>" data-preferits>Afegir a preferits</button>
            <?php endif ?>
        </div>
    </section>
    <?php if ($related): ?>
        <section class="product-related">
            <h2>També et pot agradar</h2>
            <div role="list"><?php renderArticleSection($related); ?></div>
        </section>
    <?php endif ?>
</main>
<script src="./public/js/product.js?v=<?= assetVersion('js/product.js') ?>" defer></script>
<?php /* El pie incluye los paneles de cesta y favoritos. */ ?>
<?php require __DIR__ . '/../shared/End.php'; ?>
