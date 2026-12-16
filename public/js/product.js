// Conecta la galería y el selector de unidades con las acciones compartidas de shop.js.
(() => {
    const page = document.querySelector('.product-page');
    // PHP deja el ID de la joya en data-product. Lo convertimos a número para las acciones de tienda.
    // dataset entrega texto. Convertir el ID aquí evita comparar una cadena con los identificadores
    // numéricos de la tienda.
    const id = Number(page.dataset.product);
    const thumbs = page.querySelectorAll('.product-gallery button');
    thumbs.forEach(button => button.onclick = () => {
        const container = page.querySelector('.product-hero .jewel-photo');
        const image = container.querySelector('img') || new Image();
        image.alt = page.querySelector('h1').textContent;
        image.src = button.querySelector('img').src;
        container.append(image);
        thumbs.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
    });
    const fav = page.querySelector('[data-preferits]');
    if (fav) fav.onclick = () => window.toggleWishlist(id, fav);
    const quantity = page.querySelector('output');
    const heart = page.querySelector('.product-heart');

    // La vista marca el corazón con data-product-login solo cuando se visita sin sesión.
    if (heart.hasAttribute('data-product-login')) {
        // El catálogo gestiona los corazones de las recomendaciones por delegación.
        page.querySelectorAll('[data-product-login], .product-related [data-card-cart]').forEach(button => {
            button.addEventListener('click', event => {
                // Evita que el mismo clic llegue al gestor de la tienda y añada la joya a la cesta.
                event.stopPropagation();
                // Pasamos el botón para que el foco pueda volver a él al cerrar el aviso.
                window.ShopJS.openAuthModal(button);
            });
        });
    } else {
        // Con sesión, el corazón añade o quita la joya de favoritos.
        heart.onclick = () => window.toggleWishlist(id, heart);
    }
    page.querySelectorAll('[data-step]').forEach(button => {
        button.onclick = () => {
            const next = Number(quantity.value) + Number(button.dataset.step);
            quantity.value = Math.max(1, Math.min(next, Number(quantity.dataset.max)));
        };
    });
    const add = page.querySelector('#product-add');
    if (add) add.onclick = () => window.addToCart(id, Number(quantity.value), add);
})();
