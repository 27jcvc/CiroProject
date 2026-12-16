// Galería y confirmación de borrado de joyas. El formulario funciona también sin JavaScript.
(function () {
  const dialog = document.getElementById('jd-delete');
  if (dialog && dialog.showModal) {
    // El HTML ya incluye open. Hay que cerrar el diálogo antes de activar el modo modal.
    dialog.close();
    // showModal coloca el diálogo por encima del contenido e impide interactuar con el resto de la
    // página mientras se confirma el borrado.
    dialog.showModal();
    dialog.addEventListener('cancel', event => {
      event.preventDefault();
      location.replace(dialog.querySelector('a').href);
    });
  }

  // La confirmación sobre el listado no incluye una galería.
  const photo = document.getElementById('jd-photo');
  if (!photo) return;
  photo.addEventListener('error', () => photo.hidden = true);
  photo.addEventListener('load', () => photo.hidden = false);
  if (photo.complete && !photo.naturalWidth) photo.hidden = true;
  const buttons = document.querySelectorAll('.jd-thumbs button');
  buttons.forEach(button => button.addEventListener('click', () => {
    photo.src = button.querySelector('img').src;
    buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
  }));
})();
