<?php /* El número que aparece en la página es informativo. ErrorController también envía el estado HTTP
   para los clientes que no leen el HTML. */
/* Presentación del error al visitante. ErrorController se ocupa del estado HTTP de la respuesta. */ ?>
<?php
$sitePage = 'error';
// Cabecera y recursos de las páginas públicas.
require __DIR__ . '/../shared/Start.php';
?>
<main id="contingut-principal" class="error-page" tabindex="-1">
    <strong><?= $status ?></strong>
    <h1><?= htmlspecialchars($pageTitle) ?></h1>
    <p><?= htmlspecialchars($description) ?></p>
    <div class="error-links">
        <a href="index.php?action=home">Tornar a l’inici</a>
        <a href="index.php?action=shop">Anar a la botiga</a>
    </div>
</main>
<?php /* El pie incluye los paneles de cesta y favoritos. */ ?>
<?php require __DIR__ . '/../shared/End.php'; ?>
