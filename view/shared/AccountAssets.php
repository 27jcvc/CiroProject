<?php /* Condicionar los recursos al ID evita descargar el código de un menú que los visitantes anónimos
   no pueden abrir. */
/* Centraliza los recursos del menú de cuenta para reutilizarlos donde se muestra el mismo menú. */ ?>
<?php if (!empty($viewer['id'])): ?>
<link rel="stylesheet" href="./public/css/account.css?v=<?= assetVersion('css/account.css') ?>">
<script defer src="./public/js/account.js?v=<?= assetVersion('js/account.js') ?>"></script>
<?php endif; ?>
