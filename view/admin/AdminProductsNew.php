<?php
/* Usar productId para distinguir edición y alta permite compartir los campos y sus mensajes de
   validación. */
// Formulario compartido por el alta y la edición. El controlador suministra la galería y los errores.
$currentPage = 'products';
$jewelForm = true;
$adminPageTitle = $productId ? 'Edita la joia' : 'Nova joia';
$adminPageSubtitle = $productId ? 'Actualitza les dades de la joia' : 'Afegeix una joia a la base de dades';
$esc = static fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
// El panel necesita el HTML de el formulario de la joya antes de montar la página.
ob_start();
?>
<?php foreach ($errors as $error): ?>
    <p role="alert" class="jewel-note"><?= $esc($error) ?></p>
<?php endforeach ?>
<form id="jewel" method="post" enctype="multipart/form-data"
      action="?action=admin&amp;admin_page=products&amp;admin_action=<?= $productId ? 'update' : 'store' ?>">
    <input type="hidden" name="id" value="<?= $productId ?>">
    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>">
    <section>
        <label class="photo-pick" id="imagenes">
            <input id="photos" type="file" name="photos[]" multiple accept="image/png,image/jpeg" class="sr-only">
            <b>+</b>Fes clic per afegir una imatge
            <small>PNG o JPG · màx. 5 MB</small>
        </label>
        <p class="j-label" id="photo-total" aria-live="polite">Imatges</p>
        <div id="photo-grid">
            <?php foreach ($gallery as $index => $src): ?>
                <div><img src="<?= $esc($src) ?>" alt="Imatge <?= $index+1 ?>">
                    <input type="hidden" name="keep[]" value="<?= $index ?>">
                    <button type="button" aria-label="Treu la imatge <?= $index+1 ?>">×</button>
                </div>
            <?php endforeach ?>
            <button type="button" id="more-photos" aria-label="Afegeix una imatge">+</button>
        </div>
        <small>Pots afegir fins a 6 imatges.<br>La primera serà la principal.</small>
        <p role="alert" id="photo-error"></p>
        <details <?= !empty($imageUrl) ? 'open' : '' ?>>
            <summary>Utilitza un URL com a portada</summary>
            <input name="imatge" type="url" maxlength="500" aria-label="URL de portada" placeholder="https://" value="<?= $esc($imageUrl ?? '') ?>">
        </details>
    </section>
    <section class="j-fields">
        <label>Nom<input name="titol" required maxlength="255" value="<?= $esc($product['titol']) ?>"></label>
        <label>Material<input name="material" maxlength="120" value="<?= $esc($product['material'] ?? '') ?>"></label>
        <label>Pedra<input name="pedra" maxlength="120" value="<?= $esc($product['pedra'] ?? '') ?>"></label>
        <label>Categoria<select name="categoria" <?= !$productId ? 'required' : '' ?>>
            <option value="">Selecciona una categoria</option>
            <?php foreach ($categories as $key => $name): ?>
                <option value="<?= $key ?>" <?= ($product['categoria'] ?? '') === $key ? 'selected' : '' ?>><?= $name ?></option>
            <?php endforeach ?>
        </select></label>
        <label>Preu (€)<input name="preu" type="number" step=".01" min="0" max="99999999.99" required value="<?= $esc($product['preu']) ?>"></label>
        <label>Estoc<input name="stock" type="number" min="0" max="2147483647" required value="<?= (int) $product['stock'] ?>"></label>
        <label>Descripció<textarea name="cos" rows="4" required><?= $esc($product['cos']) ?></textarea></label>
        <fieldset id="diameters">
            <legend>Diàmetres disponibles (només per a anells)</legend>
            <?php foreach ($sizes as $size): ?>
                <label><input type="checkbox" name="diametres[]" value="<?= $size ?>" <?= in_array($size, explode(',', $product['diametres'] ?? ''), true) ? 'checked' : '' ?>>
                    <span><?= str_replace('.', ',', $size) ?> mm</span></label>
            <?php endforeach ?>
        </fieldset>
        <footer><a href="?action=admin&amp;admin_page=products">Cancel·la</a><button type="submit">Desa la joia</button></footer>
    </section>
</form>
<script defer src="./public/js/admin-jewel.js"></script>
<?php
// El contenido queda listo para AdminLayout.
$adminContent = ob_get_clean();
// AdminLayout añade la navegación del panel.
require __DIR__ . '/AdminLayout.php';
