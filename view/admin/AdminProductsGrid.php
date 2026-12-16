<?php
/* viewMode identifica la presentación y currentPage la sección. Cambiar a tabla mantiene activa la
   sección de joyas. */
// Cada iteración representa una joya como tarjeta. Su ID conecta los enlaces de detalle y borrado con el registro correspondiente.
/**
 * Admin Products Grid - Vista de cuadrícula
 */


$currentPage = 'products';
$viewMode = 'grid';

// Capçalera de la pàgina (la renderitza AdminLayout)
$adminPageTitle = 'Joies';
$adminPageSubtitle = 'Totes les joies del catàleg';
$adminHeaderActions = '<div class="inline-flex overflow-hidden rounded-lg border border-field-line text-[13px] font-medium" role="group" aria-label="Vista">
    <a href="index.php?action=admin&admin_page=products&view=grid" class="px-4 py-2.5 bg-colorPrimary text-white">Graella</a>
    <a href="index.php?action=admin&admin_page=products&view=table" class="px-4 py-2.5 bg-white text-ink hover:bg-panel">Taula</a>
  </div><a href="index.php?action=admin&admin_page=products&admin_action=create" class="inline-flex items-center justify-center gap-2 rounded-[10px] bg-colorPrimary px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover px-6">+ Nova joia</a>';

// El panel necesita el HTML de esta sección antes de montar la página.
ob_start();
?>
<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Catàleg">
  <?php if (empty($products)): ?>
    <div class="col-span-full flex h-64 items-center justify-center text-muted">No hi ha productes.</div>
  <?php else: ?>
    <?php foreach ($products as $product): ?>
      <?php
        [$id, $name, $description, $price, $image, $available, $stock, $category] = \App\Helpers\Format::adminProduct($product);
      ?>
      <article class="rounded-xl border border-card-line bg-white shadow-card p-2.5">
        <div class="relative flex h-[148px] items-center justify-center rounded-lg border border-card-line bg-panel text-xs text-muted">
          <?php if ($image): ?>
            <img src="<?= $image ?>" alt="<?= $name ?>" class="w-full h-full object-cover rounded-lg">
          <?php else: ?>
            IMG
          <?php endif; ?>
          <div class="absolute right-2 top-2">
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-ink rounded-full bg-white/90 px-2.5 py-1.5 ">
              <input type="checkbox" class="peer sr-only" <?= $available ? 'checked' : '' ?> data-switch data-id="<?= $id ?>" data-field="disponible" data-on="Disponible" data-off="No disponible">
              <span class="relative h-[18px] w-[34px] shrink-0 rounded-full bg-[#bdb2a8] transition-colors after:absolute after:left-[2px] after:top-[2px] after:size-[14px] after:rounded-full after:bg-white after:transition-transform peer-checked:bg-colorPrimary peer-checked:after:translate-x-4 peer-focus-visible:ring-2 peer-focus-visible:ring-colorPrimary/40"></span>
              <span data-switch-label><?= $available ? 'Disponible' : 'No disponible' ?></span>
            </label>
          </div>
        </div>
        <div class="px-1.5 pb-1.5 pt-3">
          <h2 class="text-sm font-semibold"><?= $name ?></h2>
          <p class="mt-1 text-xs text-muted"><?= $category ?> · Estoc: <?= $stock ?></p>
          <p class="mt-1.5 text-[13px] font-semibold text-colorPrimary"><?= $price ?></p>
          <div class="mt-3 grid grid-cols-2 gap-2.5">
            <a href="<?= htmlspecialchars($listUrl) ?>&amp;admin_action=view&id=<?= $id ?>" class="inline-flex items-center justify-center gap-2 rounded-lg border border-field-line bg-white px-4 py-2 text-[13px] text-ink transition-colors hover:bg-panel py-2.5">Mostra els detalls</a>
            <a href="<?= htmlspecialchars($listUrl) ?>&amp;admin_action=delete&id=<?= $id ?>" class="inline-flex items-center justify-center gap-2 rounded-lg border border-field-line bg-white px-4 py-2 text-[13px] text-colorPrimary transition-colors hover:bg-panel py-2.5">Elimina</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php /* Dibuja los enlaces de página con los filtros y el total calculados para este listado. */ ?>
<?php require __DIR__ . '/AdminPagination.php'; ?>
<?php /* Recuperamos el HTML y cerramos el búfer. AdminLayout inserta esa cadena en su zona de
   contenido. */ ?>
<?php $adminContent = ob_get_clean(); ?>
<?php /* Coloca el contenido de esta sección en el marco común con el menú y la cabecera de
   administración. */ ?>
<?php require __DIR__ . '/AdminLayout.php'; ?>
