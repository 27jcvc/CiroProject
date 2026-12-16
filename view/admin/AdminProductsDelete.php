<?php /* El título se escapa incluso en la confirmación para que las etiquetas escritas en el nombre se
   vean como texto. */
// El identificador viene de la ficha seleccionada, independientemente de la última fila del listado. ?>
<dialog open id="jd-delete" aria-labelledby="jd-title" aria-describedby="jd-warning">
    <h2 id="jd-title">Vols eliminar la joia?</h2>
    <p id="jd-warning">S’eliminarà «<?= htmlspecialchars(\App\Helpers\Format::catalogText($deleteTarget['titol'])) ?>» de la base de dades.<br>Aquesta acció no es pot desfer.</p>
    <form method="post" action="<?= htmlspecialchars($listUrl) ?>&amp;admin_action=delete">
        <input type="hidden" name="id" value="<?= (int) $deleteTarget['id'] ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <a autofocus class="jd-btn" href="<?= htmlspecialchars($cancelUrl) ?>">Cancel·la</a>
        <button class="jd-btn jd-primary" type="submit">Elimina</button>
    </form>
</dialog>
