<?php /* aria-current comunica la página activa a los lectores de pantalla sin depender del color del
   enlace. */
/* Cabecera de navegación. Reúne accesos comunes para que las páginas compartan la misma entrada a la tienda. */ ?>
<header class="site-header">
    <a href="index.php?action=home" aria-label="Ciro, inici"><img src="./public/logo/logoNegre.png" alt="Ciro"
            class="site-logo"></a>
    <nav aria-label="Navegació principal">
        <a href="index.php?action=shop" <?= $sitePage === 'shop' ? 'aria-current="page"' : '' ?>>Botiga</a>
        <a href="index.php?action=home#qui-som" id="nav-qui-som">Qui som?</a>
        <?php if ($sitePage === 'home' && ($viewer['role'] ?? '') === 'admin'): ?>
            <a href="index.php?action=admin">Panell</a>
        <?php else: ?>
            <a href="index.php?action=contacto" <?= $sitePage === 'contacto' ? 'aria-current="page"' : '' ?>>Contacte</a>
        <?php endif; ?>
    </nav>
    <div class="site-actions">
        <?php if (!empty($viewer['id'])): ?>
            <?php /* Menú de cuenta de esta cabecera. */ ?>
            <?php require __DIR__ . '/AccountMenu.php'; ?>
        <?php else: ?>
            <a class="site-button" href="index.php?action=login">Iniciar sessió</a>
            <a class="site-button" href="index.php?action=register">Crear compte</a>
        <?php endif; ?>
        <?php /* Dibuja los accesos a cesta y favoritos. $useDrawers indica si deben abrir paneles laterales. */ ?>
        <?php $useDrawers = true;
        require __DIR__ . '/CommerceActions.php'; ?>
    </div>
</header>