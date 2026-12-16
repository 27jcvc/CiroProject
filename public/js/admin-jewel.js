// Sincroniza la previsualización de las fotos del editor. La validación definitiva se realiza en JewelPhotos.php.
// Conserva las fotos de la base de datos por índice y las nuevas como File hasta enviar el formulario.
(() => {
    const form = document.querySelector('#jewel');
    const picker = form.querySelector('#photos');
    const grid = form.querySelector('#photo-grid');
    const more = grid.querySelector('#more-photos');
    const error = form.querySelector('#photo-error');
    const url = form.elements.imatge;
    // Map permite retirar una foto pendiente por su clave aunque haya cambiado el orden de las
    // miniaturas.
    const pending = new Map();
    /**
     * La foto indicada por URL también ocupa una de las seis plazas de la galería.
     * @returns {number} Número de fotos seleccionadas.
     */
    const count = () => grid.querySelectorAll('img').length + Number(!!url.value.trim());

    /**
     * Actualiza los controles de la galería según las fotos seleccionadas.
     * @returns {void}
     */
    function sync() {
        const files = new DataTransfer();
        pending.forEach(file => files.items.add(file));
        picker.files = files.files;
        form.querySelector('#photo-total').textContent = 'Imatges (' + count() + ' de 6)';
        more.hidden = count() >= 6;
        url.setCustomValidity(count() > 6 ? 'Només s’admeten sis imatges.' : '');
    }
    more.onclick = () => picker.click();
    url.oninput = sync;
    picker.onchange = () => {
        error.textContent = '';
        for (const file of picker.files) {
            if (count() >= 6 || !['image/png','image/jpeg'].includes(file.type) || file.size > 5242880) {
                error.textContent = 'Màxim de 6 fotos en PNG o JPG de fins a 5 MB cadascuna.';
                continue;
            }
            const tile = document.createElement('div');
            const img = new Image();
            img.alt = file.name;
            img.src = URL.createObjectURL(file);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.setAttribute('aria-label', 'Treu ' + file.name);
            tile.append(img, remove);
            grid.insertBefore(tile, more);
            pending.set(tile, file);
        }
        sync();
    };
    grid.addEventListener('click', event => {
        const tile = event.target.closest('#photo-grid > div');
        if (!tile || !event.target.matches('button')) return;
        if (pending.delete(tile)) URL.revokeObjectURL(tile.querySelector('img').src);
        tile.remove();
        error.textContent = '';
        sync();
        picker.focus();
    });
    const category = form.elements.categoria;
    category.onchange = () => form.querySelector('#diameters').disabled = category.value !== 'anells';
    category.onchange();
    sync();
})();
