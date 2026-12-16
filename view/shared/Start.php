<?php /* La etiqueta base en páginas de error permite resolver los recursos aunque la URL solicitada
   tenga varios niveles de directorios. */
/* Inicio del documento de las páginas públicas. Los módulos de catálogo y paneles se cargan antes que shop.js. */ ?>
<!doctype html>
<html lang="ca" class="scroll-smooth motion-reduce:scroll-auto">
<head>
<?php /* El favicon es común a la tienda y a los paneles. */ ?>
    <?php require __DIR__ . '/../shared/Favicon.php'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if ($sitePage === 'error'): ?>
        <base href="<?= htmlspecialchars($basePath) ?>">
    <?php endif; ?>
    <title><?= htmlspecialchars($pageTitle) ?> · Ciro</title>
    <link rel="stylesheet" href="./public/src/output.css">
    <link rel="stylesheet" href="./public/css/site.css?v=<?= assetVersion('css/site.css') ?>">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,600;1,500;1,600&display=swap">
    <link rel="stylesheet" href="./public/css/icons.css">
    <script defer src="./public/js/shop-drawers.js?v=<?= assetVersion('js/shop-drawers.js') ?>"></script>
    <script defer src="./public/js/shop-catalog.js?v=<?= assetVersion('js/shop-catalog.js') ?>"></script>
    <script defer src="./public/js/shop.js?v=<?= assetVersion('js/shop.js') ?>"></script>
<?php /* Estilos y posición del menú de cuenta. */ ?>
    <?php require __DIR__ . '/AccountAssets.php'; ?>
    <link rel="stylesheet" href="./public/css/commerce.css?v=<?= assetVersion('css/commerce.css') ?>">
</head>
<body class="ciro-site" data-logged-in="<?= empty($viewer['id']) ? '0' : '1' ?>">
    <a class="skip-link" href="#contingut-principal">Saltar al contingut principal</a>
<?php /* Inserta la navegación común de la tienda en este punto de la página. */ ?>
    <?php require __DIR__ . '/Header.php'; ?>
