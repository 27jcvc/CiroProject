"use strict"; // Gestiona los paneles de cesta y favoritos, sus botones y el foco.
/**
 * Conecta la cesta y los favoritos con el estado compartido.
 * @param {Object} dependencies Estado, ajax, formato, avisos, contadores y diálogo de acceso.
 * @returns {Object} Controles de los dos paneles.
 */
function createShopDrawers({
    state, ajax, escapeHtml, formatPrice, updateWishlistButtons, showToast,
    updateCartBadge, updateWishlistBadge, openAuthModal
}) {

    // CALAIX DEL CARRET (DRAWER) - Estil Figma

    /**
     * Abre el panel de la cesta y solicita su contenido.
     * @returns {void}
     */
    function openCart() {
        if (document.querySelector('#wishlist-drawer:not(.invisible)')) closeWishlist();
        const overlay = document.getElementById('cart-overlay');
        const drawer = document.getElementById('cart-drawer');
        const btn = document.getElementById('cart-button');
        if (!drawer || !overlay) return;
        overlay.classList.remove('hidden');
        drawer.classList.remove('translate-x-full', 'invisible');
        if (btn) btn.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden');
        renderCartDrawer();
        const closeBtn = document.getElementById('cart-close');
        // Mover el foco al botón de cierre permite salir del panel con el teclado sin recorrer antes la
        // página de fondo.
        if (closeBtn) closeBtn.focus();
    }

    /**
     * Cierra el panel de la cesta.
     * @returns {void}
     */
    function closeCart() {
        const overlay = document.getElementById('cart-overlay');
        const drawer = document.getElementById('cart-drawer');
        const btn = document.getElementById('cart-button');
        if (!drawer || !overlay) return;
        overlay.classList.add('hidden');
        drawer.classList.add('translate-x-full', 'invisible');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('overflow-hidden');
        if (btn) btn.focus();
    }

    /**
     * Renderitza el contingut del calaix del carret des de la sessió (AJAX)
     */
    // Al abrir el panel se recupera el contenido de la cesta para mostrar cantidades y precios actualizados.
    /**
     * Consulta la cesta y actualiza sus líneas e importes.
     * @returns {Promise<void>} Finaliza tras actualizar el panel.
     */
    async function renderCartDrawer() {
        const body = document.getElementById('cart-drawer-body');
        const foot = document.getElementById('cart-drawer-foot');
        const countEl = document.getElementById('cart-drawer-count');
        if (!body || !foot) return;

        try {
            const result = await ajax('cart_get', {}, 'GET');
            if (!result.success) {
                body.innerHTML = '<p class="text-colorSubtitol text-sm py-10 text-center">No s\'ha pogut carregar el carret.</p>';
                foot.innerHTML = '';
                return;
            }

            const cart = result.data.cart || [];
            const count = result.data.count || 0;
            const total = result.data.total || 0;

            if (countEl) countEl.textContent = count === 1 ? '1 article' : count + ' articles';

            if (!cart.length) {
                body.innerHTML = '<p class="text-colorSubtitol text-sm py-10 text-center">La teva cistella està buida.</p>';
                foot.innerHTML = '<a href="index.php?action=shop" class="block text-center w-full border border-colorBorderDark/60 rounded-xl py-3 text-sm text-colorTitol hover:bg-colorFons transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">Continuar comprant</a>';
                return;
            }

            const itemsHtml = cart.map(item => {
                const id = Number(item.id);
                const titol = escapeHtml(item.titol || '');
                const preu = Number(item.preu || 0);
                const qty = Number(item.quantity || 1);
                const imatge = escapeHtml(item.imatge || '');
                const lineTotal = preu * qty;
                return `
                    <li class="flex gap-4 py-5 border-b border-colorLine">
                        <div class="w-20 h-20 rounded-lg bg-colorFons overflow-hidden shrink-0">
                            ${imatge ? '<img src="' + imatge + '" alt="" class="w-full h-full object-cover">' : ''}
                        </div>
                        <div class="flex-1 min-w-0">
                            <a class="text-sm text-colorTitol font-medium" href="?action=shop&amp;id=${id}">${titol}</a>
                            <p class="text-sm text-colorPrimary mt-1">${formatPrice(preu)}</p>
                            <div class="flex items-center justify-between mt-2">
                                <div class="inline-flex items-center border border-colorBorderDark/50 rounded-lg text-sm">
                                    <button type="button" data-action="dec" data-id="${id}" aria-label="Treure una unitat de ${titol}" class="w-8 h-8 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">−</button>
                                    <span class="w-8 text-center" aria-label="Quantitat">${qty}</span>
                                    <button type="button" data-action="inc" data-id="${id}" aria-label="Afegir una unitat de ${titol}" class="w-8 h-8 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">+</button>
                                </div>
                                <button type="button" data-action="remove" data-id="${id}" aria-label="Elimina ${titol}" class="text-xs text-colorSubtitol hover:text-colorPrimary underline cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">Elimina</button>
                            </div>
                            <p class="text-sm text-colorTitol mt-2 font-semibold">Subtotal: ${formatPrice(lineTotal)}</p>
                        </div>
                    </li>
                `;
            }).join('');

            body.innerHTML = '<ul class="divide-y divide-colorLine">' + itemsHtml + '</ul>';

            const formattedTotal = formatPrice(total);
            foot.innerHTML =
                '<dl class="text-sm space-y-2 mb-4">' +
                '<div class="flex justify-between"><dt class="text-colorSubtitol">Subtotal</dt><dd>' + formattedTotal + '</dd></div>' +
                '<div class="flex justify-between"><dt class="text-colorSubtitol">Enviament</dt><dd class="text-colorPrimary">Gratuït</dd></div>' +
                '<div class="flex justify-between border-t border-colorLine pt-3 text-lg font-semibold"><dt>Total</dt><dd>' + formattedTotal + '</dd></div>' +
                '</dl>' +
                '<button type="button" data-action="checkout" class="w-full bg-colorPrimary hover:bg-colorPrimary-hover text-colorBtnText rounded-xl py-3 text-sm font-medium cursor-pointer transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2"><span class="commerce-icon commerce-cart mr-2" aria-hidden="true"></span>Finalitzar compra</button>' +
                '<button type="button" data-action="close" class="w-full mt-3 border border-colorBorderDark/60 rounded-xl py-3 text-sm text-colorTitol hover:bg-colorFons cursor-pointer transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">Continuar comprant</button>' +
                '<p id="cart-note" class="text-xs text-colorSubtitol mt-4">Pagament segur · Devolució en 30 dies</p>';
        } catch (error) {
            console.error('Error renderCartDrawer:', error);
            body.innerHTML = '<p class="text-colorSubtitol text-sm py-10 text-center">Error en carregar el carret.</p>';
            foot.innerHTML = '';
        }
    }

    /**
     * Conecta las acciones de las líneas de la cesta.
     * @returns {void}
     */
    function initCartDrawerActions() {
        const drawer = document.getElementById('cart-drawer');
        if (!drawer) return;

        // Obrir/tancar
        const btn = document.getElementById('cart-button');
        const overlay = document.getElementById('cart-overlay');
        const closeBtn = document.getElementById('cart-close');
        if (btn) btn.addEventListener('click', openCart);
        if (closeBtn) closeBtn.addEventListener('click', closeCart);
        if (overlay) overlay.addEventListener('click', closeCart);

        // Accions d'articles (delegat)
        drawer.addEventListener('click', async function (e) {
            const t = e.target.closest('[data-action]');
            if (!t) return;
            const action = t.dataset.action;
            const id = t.dataset.id ? Number(t.dataset.id) : null;

            if (action === 'close') { closeCart(); return; }
            if (action === 'checkout') {
                const note = document.getElementById('cart-note');
                if (note) note.textContent = 'El pagament encara no està disponible en aquesta versió.';
                return;
            }

            /**
             * Vuelve a consultar la cesta tras una modificación para mostrar las cantidades que aceptó el servidor.
             * @returns {Promise<void>} Fin de la actualización.
             */
            async function refresh() {
                const res = await ajax('cart_get', {}, 'GET');
                if (res.success) {
                    state.cart = res.data.cart || [];
                    renderCartDrawer();
                    updateCartBadge(res.data.count);
                }
            }

            if (action === 'inc' && id) {
                const qtySpan = t.closest('li')?.querySelector('[aria-label="Quantitat"]');
                const currentQty = qtySpan ? Number(qtySpan.textContent) : 1;
                const result = await ajax('cart_update', { article_id: id, quantity: currentQty + 1 }, 'POST');
                if (!result.success) showToast(result.message || 'Estoc insuficient', 'error');
                await refresh();
                return;
            }
            if (action === 'dec' && id) {
                const qtySpan = t.closest('li')?.querySelector('[aria-label="Quantitat"]');
                const currentQty = qtySpan ? Number(qtySpan.textContent) : 1;
                if (currentQty > 1) {
                    await ajax('cart_update', { article_id: id, quantity: currentQty - 1 }, 'POST');
                } else {
                    await ajax('cart_remove', { article_id: id }, 'POST');
                }
                await refresh();
                return;
            }
            if (action === 'remove' && id) {
                await ajax('cart_remove', { article_id: id }, 'POST');
                await refresh();
                return;
            }
        });

        // Teclat: ESC tanca, Tab atrapa focus
        document.addEventListener('keydown', function (e) {
            if (drawer.classList.contains('invisible')) return;
            if (e.key === 'Escape') { closeCart(); return; }
            if (e.key === 'Tab') {
                const f = drawer.querySelectorAll('button, a[href]');
                if (!f.length) return;
                const first = f[0], last = f[f.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
    }

    // Inicialització del calaix del carret
    /**
     * Conecta los controles de apertura y cierre de la cesta.
     * @returns {void}
     */
    function initCartDrawer() {
        if (document.getElementById('cart-drawer')) {
            initCartDrawerActions();
            // Carrega el carret al iniciar i actualitza el badge
            ajax('cart_get', {}, 'GET').then(result => {
                if (result.success) {
                    state.cart = result.data.cart || [];
                    updateCartBadge(result.data.count);
                }
            });
        }
    }

    // CALAIX DELS PREFERITS (DRAWER)

    /**
     * Abre los favoritos y solicita su contenido.
     * @returns {void}
     */
    function openWishlist() {
        if (document.querySelector('#cart-drawer:not(.invisible)')) closeCart();
        const overlay = document.getElementById('wishlist-overlay');
        const drawer = document.getElementById('wishlist-drawer');
        const btn = document.getElementById('wishlist-button');
        if (!drawer || !overlay) return;
        overlay.classList.remove('hidden');
        drawer.classList.remove('translate-x-full', 'invisible');
        if (btn) btn.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden');
        renderWishlistDrawer();
        const closeBtn = document.getElementById('wishlist-close');
        if (closeBtn) closeBtn.focus();
    }

    /**
     * Cierra el panel de favoritos.
     * @returns {void}
     */
    function closeWishlist() {
        const overlay = document.getElementById('wishlist-overlay');
        const drawer = document.getElementById('wishlist-drawer');
        const btn = document.getElementById('wishlist-button');
        if (!drawer || !overlay) return;
        overlay.classList.add('hidden');
        drawer.classList.add('translate-x-full', 'invisible');
        if (btn) {
            btn.setAttribute('aria-expanded', 'false');
            btn.focus();
        }
        document.body.classList.remove('overflow-hidden');
    }

    /**
     * Recupera y presenta las joyas guardadas.
     * @returns {Promise<void>} Finaliza al procesar los favoritos.
     */
    async function renderWishlistDrawer() {
        const body = document.getElementById('wishlist-drawer-body');
        const foot = document.getElementById('wishlist-drawer-foot');
        const countEl = document.getElementById('wishlist-drawer-count');
        if (!body || !foot) return;

        try {
            const result = await ajax('wishlist_get', {}, 'GET');
            if (!result.success) {
                if (result.errors && result.errors.code === 'auth_required') {
                    state.loggedIn = false;
                    updateWishlistBadge(0);
                    closeWishlist();
                    openAuthModal();
                    return;
                }
                body.innerHTML = '<p class="text-colorSubtitol text-sm py-10 text-center">No s\'ha pogut carregar els preferits.</p>';
                foot.innerHTML = '';
                return;
            }

            state.wishlist = result.data.ids.map(Number);
            updateWishlistButtons(state.wishlist);
            updateWishlistBadge(result.data.count);
            const items = result.data.wishlist || [];
            const count = result.data.count || 0;

            if (countEl) countEl.textContent = count === 1 ? '1 article' : count + ' articles';

            if (!items.length) {
                body.innerHTML = '<p class="text-colorSubtitol text-sm py-10 text-center">Encara no tens articles als preferits.</p>';
                foot.innerHTML = '<button type="button" data-action="close" class="w-full border border-colorBorderDark/60 rounded-xl py-3 text-sm text-colorTitol hover:bg-colorFons cursor-pointer transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">Continuar comprant</button>';
                return;
            }

            const itemsHtml = items.map(item => {
                const id = Number(item.id);
                const titol = escapeHtml(item.titol || '');
                const preu = Number(item.preu || 0);
                const imatge = escapeHtml(item.imatge || '');
                return `
                    <li class="flex gap-4 py-5 border-b border-colorLine">
                        <div class="w-20 h-20 rounded-lg bg-colorFons overflow-hidden shrink-0">
                            ${imatge ? '<img src="' + imatge + '" alt="" class="w-full h-full object-cover">' : ''}
                        </div>
                        <div class="flex-1 min-w-0">
                            <a class="text-sm text-colorTitol font-medium" href="?action=shop&amp;id=${id}">${titol}</a>
                            <p class="text-sm text-brand-dark mt-1">${formatPrice(preu)}</p>
                            <div class="flex flex-wrap items-center gap-3 mt-3">
                                <button type="button" data-action="add" data-id="${id}" ${Number(item.stock) > 0 ? "" : "disabled"}
                                    aria-label="Afegir a la cistella: ${titol}"
                                    class="bg-colorPrimary hover:bg-colorPrimary-hover text-colorBtnText text-xs px-3 py-1 rounded-md transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">
                                    ${Number(item.stock) > 0 ? 'Afegir a la cistella' : 'Sense estoc'}
                                </button>
                                <button type="button" data-action="remove" data-id="${id}"
                                    aria-label="Treure de preferits: ${titol}"
                                    class="text-xs text-colorSubtitol hover:text-colorPrimary underline cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">
                                    Elimina
                                </button>
                            </div>
                        </div>
                    </li>
                `;
            }).join('');

            body.innerHTML = '<ul class="divide-y divide-colorLine">' + itemsHtml + '</ul>';
            foot.innerHTML =
                '<p class="text-sm text-colorSubtitol mb-4">' + (count === 1 ? '1 article desat' : count + ' articles desats') + '</p>' +
                '<button type="button" data-action="close" class="w-full border border-colorBorderDark/60 rounded-xl py-3 text-sm text-colorTitol hover:bg-colorFons cursor-pointer transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">Continuar comprant</button>';
        } catch (error) {
            console.error('Error renderWishlistDrawer:', error);
            body.innerHTML = '<p class="text-colorSubtitol text-sm py-10 text-center">Error en carregar els preferits.</p>';
            foot.innerHTML = '';
        }
    }

    /**
     * Conecta las acciones de cada favorito.
     * @returns {void}
     */
    function initWishlistDrawerActions() {
        const drawer = document.getElementById('wishlist-drawer');
        if (!drawer) return;

        const btn = document.getElementById('wishlist-button');
        const overlay = document.getElementById('wishlist-overlay');
        const closeBtn = document.getElementById('wishlist-close');
        if (btn) {
            btn.addEventListener('click', function () {
                if (!state.loggedIn) {
                    openAuthModal(btn);
                    return;
                }
                openWishlist();
            });
        }
        if (closeBtn) closeBtn.addEventListener('click', closeWishlist);
        if (overlay) overlay.addEventListener('click', closeWishlist);

        drawer.addEventListener('click', async function (e) {
            const t = e.target.closest('[data-action]');
            if (!t) return;
            const action = t.dataset.action;
            const id = t.dataset.id ? Number(t.dataset.id) : null;

            if (action === 'close') { closeWishlist(); return; }

            if (action === 'add' && id) {
                await window.addToCart(id, 1, t);
                return;
            }

            if (action === 'remove' && id) {
                t.disabled = true;
                try {
                    const result = await ajax('wishlist_toggle', { article_id: id, desired: 'remove' });
                    if (result.success) {
                        state.wishlist = (result.data.wishlist || []).map(Number);
                        updateWishlistButtons(state.wishlist);
                        updateWishlistBadge(result.data.count);
                        showToast('Eliminat de favorits', 'info');
                        await renderWishlistDrawer();
                    } else if (result.errors && result.errors.code === 'auth_required') {
                        state.loggedIn = false;
                        updateWishlistBadge(0);
                        closeWishlist();
                        openAuthModal();
                    } else {
                        showToast(result.message || 'Error', 'error');
                    }
                } catch (error) {
                    console.error('Error removeWishlist:', error);
                    showToast('Error de connexió', 'error');
                } finally {
                    t.disabled = false;
                }
            }
        });

        document.addEventListener('keydown', function (e) {
            if (drawer.classList.contains('invisible')) return;
            if (e.key === 'Escape') { closeWishlist(); return; }
            if (e.key === 'Tab') {
                const f = drawer.querySelectorAll('button, a[href]');
                if (!f.length) return;
                const first = f[0], last = f[f.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
    }

    /**
     * Conecta los controles del panel de favoritos.
     * @returns {void}
     */
    function initWishlistDrawer() {
        if (document.getElementById('wishlist-drawer')) {
            initWishlistDrawerActions();
        }
    }
    return { closeWishlist, closeCart, renderWishlistDrawer, initCartDrawer, initWishlistDrawer };
}
