<?php
/* Guardar listUrl como destino de vuelta conserva el contexto del listado desde el que se abrió la
   ficha. */
$currentPage = 'products';
// La ficha recibe los datos validados y la URL del listado con sus filtros activos.
$adminBackUrl = $listUrl;
$adminPageTitle = \App\Helpers\Format::catalogText($product['titol']);
// %04d muestra el ID con al menos cuatro cifras. El ID 7 se presenta como JOY-0007 sin modificar
// la base de datos.
$adminPageSubtitle = sprintf('Ref. JOY-%04d', $productId);
$esc = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$editUrl = $listUrl . '&admin_action=edit&id=' . $productId;
$available = (bool) $product['disponible'];
$info = [
    'Categoria' => $categories[$product['categoria'] ?? ''] ?? ($product['categoria'] ?? ''),
    'Material' => $product['material'] ?? '',
    'Pedra' => $product['pedra'] ?? '',
    'Preu' => \App\Helpers\Format::price($product['preu']),
    'Estoc' => $product['stock'] . ($product['stock'] == 1 ? ' unitat' : ' unitats'),
    // Solo convertimos la fecha si existe. Las joyas antiguas sin fecha de alta muestran «Sin
    // registrar».
    'Creada el' => empty($product['creada_el']) ? 'Sense registrar' : date('d/m/Y', strtotime($product['creada_el'])),
];
// Capturamos primero los botones Editar y Eliminar para colocarlos junto al título en
// AdminLayout.
ob_start();
?>
<a class="jd-btn" href="<?= $esc($editUrl) ?>">Edita</a>
<a class="jd-btn jd-primary" href="<?= $esc($listUrl) ?>&amp;admin_action=delete&amp;from=detail&amp;id=<?= $productId ?>">Elimina la joia</a>
<?php
// Recogemos los botones en una cadena y cerramos el búfer de la cabecera.
$adminHeaderActions = ob_get_clean();
// Abrimos otro búfer para el cuerpo de la ficha. Los botones de la cabecera ya están
// guardados.
ob_start();
?>
<div class="jd-detail">
    <section aria-label="Imatges">
        <div class="jd-cover">
            <span>No hi ha cap imatge disponible</span>
            <?php if ($gallery): ?><img id="jd-photo" src="<?= $esc($gallery[0]) ?>" alt="<?= $esc($adminPageTitle) ?>"><?php endif ?>
        </div>
        <div class="jd-thumbs">
            <?php foreach ($gallery as $index => $src): ?>
                <button type="button" aria-label="Mostra la imatge <?= $index + 1 ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>">
                    <img src="<?= $esc($src) ?>" alt="">
                </button>
            <?php endforeach ?>
            <a href="<?= $esc($editUrl) ?>#imagenes" aria-label="Gestiona les imatges a l’editor">
                <?= count($gallery) < 6 ? '<b>+</b>Afegeix' : 'Edita' ?>
            </a>
        </div>
    </section>
    <section>
        <h2>Informació</h2>
        <dl>
            <?php foreach ($info as $label => $value): ?>
                <div><dt><?= $label ?></dt><dd><?= $esc($value === '' ? 'Sense especificar' : $value) ?></dd></div>
            <?php endforeach ?>
        </dl>
        <h3>Descripció</h3>
        <p class="jd-description"><?= $esc(\App\Helpers\Format::catalogText($product['cos'])) ?></p>
        <div class="jd-state">
            <h3>Estat</h3>
            <span data-switch-label aria-live="polite"><?= $available ? 'Disponible' : 'No disponible' ?></span>
        </div>
        <label class="jd-toggle">
            Visible per als usuaris
            <input type="checkbox" role="switch" data-switch data-id="<?= $productId ?>" data-field="disponible" <?= $available ? 'checked' : '' ?>>
        </label>
        <small>Si es desactiva, no apareixerà a la botiga.</small>
    </section>
</div>
<?php
// El contenido queda listo para AdminLayout.
$adminContent = ob_get_clean();
// La plantilla incluida puede leer las variables locales $adminContent y $adminHeaderActions.
// AdminLayout añade la navegación del panel.
require __DIR__ . '/AdminLayout.php';
