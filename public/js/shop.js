/**
 * shop.js - Funcionalitat AJAX per a la botiga (versió accessible)
 * 
 * Maneja:
 * - Carret de compres (add, update, remove, get)
 * - Wishlist/Favorits (toggle, get)
 * - Filtrat i cerca d'articles
 * - Paginació AJAX
 * - Notificacions toast accessibles
 * - Anunci de canvis via regió viva (aria-live)
 * 
 * @package ProjectCiro\Public\JS
 * @author Ciro Team
 * @version 3.1
 */

(function() {
    'use strict';

    // Si el servidor de imágenes no responde, queda visible el nombre de la joya.
    /**
     * Oculta la imagen fallida para mostrar su alternativa.
     * @param {HTMLImageElement} image Foto que no se pudo cargar.
     * @returns {void}
     */
    const hideBrokenPhoto = image => {
        if (image.matches?.('.jewel-photo img') && image.complete && !image.naturalWidth) image.remove();
    };
    document.addEventListener('error', event => hideBrokenPhoto(event.target), true);
    document.querySelectorAll('.jewel-photo img').forEach(hideBrokenPhoto);

    const AJAX_URL = 'index.php?action=ajax'; // Endpoint AJAX

    // Estado de la página en el navegador. La sesión de PHP conserva el carrito entre visitas.
    let state = {
        cart: [],
        wishlist: [],
        loggedIn: document.body.dataset.loggedIn === '1',
        currentPage: 1,
        currentFilters: {
            search: '',
            sort: 'id',
            order: 'DESC',
            priceMin: 0,
            priceMax: 0,
            limit: 6,
            category: 'all'
        }
    };

    // UTILITATS GENERALS I D'ACCESSIBILITAT

    /**
     * Codifica texto antes de interpolarlo en el HTML.
     * @param {string} text Texto de origen.
     * @returns {string} Texto escapado.
     */
    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const div = document.createElement('div');
        // Al asignar texto al nodo, el navegador trata las etiquetas como caracteres. Leer después
        // innerHTML devuelve el texto escapado.
        div.textContent = String(text);
        return div.innerHTML;
    }

    /**
     * Aplica el formato monetario de la tienda.
     * @param {number} price Importe en euros.
     * @returns {string} Importe localizado.
     */
    function formatPrice(price) {
        return new Intl.NumberFormat('ca-ES', {
            style: 'currency',
            currency: 'EUR',
            minimumFractionDigits: 2
        }).format(Number(price) || 0);
    }

    /**
     * Comunica cambios sin mover el foco.
     * @param {string} message Aviso para lectores de pantalla.
     * @param {string} [priority] Prioridad de la región viva.
     * @returns {void}
     */
    function announce(message, priority = 'polite') {
        const status = document.getElementById('cart-status') || createLiveRegion();
        status.setAttribute('aria-live', priority);
        // Forçar actualització
        status.textContent = '';
        setTimeout(() => {
            status.textContent = message;
        }, 100);
    }

    /**
     * Prepara el destino de avisos accesibles.
     * @returns {HTMLElement} Región disponible para anuncios.
     */
    function createLiveRegion() {
        const region = document.createElement('div');
        region.id = 'cart-status';
        region.className = 'sr-only';
        region.setAttribute('role', 'status');
        region.setAttribute('aria-live', 'polite');
        region.setAttribute('aria-atomic', 'true');
        document.body.appendChild(region);
        return region;
    }

    /**
     * Muestra un aviso temporal de la tienda.
     * @param {string} message Texto visible.
     * @param {string} [type] Estilo del aviso.
     * @param {string} [destination] Destino asociado al aviso.
     * @returns {void}
     */
    function showToast(message, type = 'info', destination = '') {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'fixed bottom-4 right-4 z-50 flex flex-col gap-2';
            container.setAttribute('role', 'region');
            container.setAttribute('aria-label', 'Notificacions');
            document.body.appendChild(container);
        }

        container.classList.add('product-notices');
        container.replaceChildren();
        container.style.pointerEvents = 'none';
        const toast = document.createElement('div');
        const colors = {
            success: 'bg-green-600',
            error: 'bg-red-600',
            info: 'bg-blue-600',
            warning: 'bg-yellow-600'
        };
        toast.className = `${colors[type] || colors.info} text-white px-4 py-2 rounded-lg shadow-lg animate-slide-in flex items-center gap-2 min-w-[250px] max-w-[350px]`;
        toast.style.pointerEvents = 'auto';
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.innerHTML = `
            <span class="flex-1 text-sm">${escapeHtml(message)}</span>
            <button type="button"
                    class="text-white/80 hover:text-white text-lg leading-none cursor-pointer" 
                    onclick="this.parentElement.remove()"
                    aria-label="Tancar notificació">&times;</button>
        `;

        if (destination) {
            toast.classList.add('commerce-notice');
            const cart = destination === 'cart';
            const body = toast.querySelector('span');
            body.textContent = cart ? 'Afegit a la cistella' : 'Afegit a preferits';
            const details = document.createElement('small');
            details.textContent = cart ? message : "Pots veure'l a la teva llista de preferits.";
            const view = document.createElement('button');
            view.textContent = cart ? 'Veure cistella' : 'Veure preferits';
            view.onclick = () => {
                toast.remove();
                document.getElementById(destination + '-button')?.click();
            };
            body.append(details, view);
            if (cart) {
                const close = document.createElement('button');
                close.textContent = 'Continuar comprant';
                close.onclick = () => toast.remove();
                body.append(close);
            }
        }
        container.appendChild(toast);

        // Anunciar a lectors de pantalla
        announce(message, 'assertive');

        // Auto-eliminar després de 4 segons
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            toast.style.transition = 'opacity 0.3s, transform 0.3s';
            setTimeout(() => toast.remove(), 300);
        }, destination ? 8000 : 4000);
    }

    /**
     * Refleja la cantidad actual de la cesta en la cabecera.
     * @param {number} count Unidades de la cesta.
     * @returns {void}
     */
    function updateCartBadge(count) {
        const badge = document.getElementById('cart-badge');
        if (badge) {
            const total = Number(count) || 0;
            badge.textContent = total;

            badge.classList.add('animate-bounce');
            setTimeout(() => badge.classList.remove('animate-bounce'), 500);
        }
    }

    /**
     * Refleja los favoritos en la cabecera.
     * @param {number} count Joyas guardadas.
     * @returns {void}
     */
    function updateWishlistBadge(count) {
        const badge = document.getElementById('wishlist-badge');
        if (!badge) return;
        const total = Number(count) || 0;
        badge.textContent = total;

        badge.classList.add('animate-bounce');
        setTimeout(() => badge.classList.remove('animate-bounce'), 500);
    }

    /**
     * Modal que demana iniciar sessió per guardar preferits
     */
    let authModalTrigger = null;

    // La cabecera, el catálogo y la ficha reutilizan el mismo aviso de Drawers.php.
    // trigger identifica el botón que abrió el aviso para recuperar el foco al cerrar.
    /**
     * Solicita identificación y conserva el control que abrió el diálogo.
     * @param {?HTMLElement} [trigger] Control de origen.
     * @returns {void}
     */
    function openAuthModal(trigger = null) {
        if (document.querySelector('#wishlist-drawer:not(.invisible)')) closeWishlist();
        if (document.querySelector('#cart-drawer:not(.invisible)')) closeCart();
        const modal = document.getElementById('auth-modal');
        if (!modal) return;
        authModalTrigger = trigger || document.activeElement;
        modal.classList.remove('hidden');
        if (authModalTrigger?.id === 'wishlist-button') authModalTrigger.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden');
        const loginLink = modal.querySelector('a[href*="action=login"]');
        if (loginLink) loginLink.focus();
    }

    /**
     * Cierra el aviso de acceso y gestiona el foco.
     * @returns {void}
     */
    function closeAuthModal() {
        const modal = document.getElementById('auth-modal');
        if (!modal || modal.classList.contains('hidden')) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (authModalTrigger && document.contains(authModalTrigger)) {
            if (authModalTrigger.id === 'wishlist-button') authModalTrigger.setAttribute('aria-expanded', 'false');
            authModalTrigger.focus();
        }
        authModalTrigger = null;
    }

    // Registra los controles de cierre una sola vez, aunque el aviso se abra varias veces.
    /**
     * Conecta las acciones y el teclado del diálogo de acceso.
     * @returns {void}
     */
    function initAuthModal() {
        const modal = document.getElementById('auth-modal');
        if (!modal) return;

        const overlay = document.getElementById('auth-modal-overlay');
        const closeBtn = document.getElementById('auth-modal-close');
        modal.querySelectorAll('[data-auth-close]').forEach(btn => btn.addEventListener('click', closeAuthModal));
        if (overlay) overlay.addEventListener('click', closeAuthModal);
        if (closeBtn) closeBtn.addEventListener('click', closeAuthModal);

        document.addEventListener('keydown', function (e) {
            if (modal.classList.contains('hidden')) return;
            if (e.key === 'Escape') { closeAuthModal(); return; }
            if (e.key === 'Tab') {
                const f = modal.querySelectorAll('button, a[href]');
                if (!f.length) return;
                const first = f[0], last = f[f.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
    }

    /**
     * Sincroniza los corazones de las tarjetas visibles.
     * @param {Array} wishlistIds Identificadores favoritos.
     * @returns {void}
     */
    function updateWishlistButtons(wishlistIds) {
        const normalizedIds = (wishlistIds || []).map(Number);

        document.querySelectorAll('[data-wishlist-id]').forEach(btn => {
            const id = Number(btn.dataset.wishlistId);
            const isInWishlist = normalizedIds.includes(id);

            btn.setAttribute('aria-pressed', String(isInWishlist));
            const label = isInWishlist ? 'Treure de preferits' : 'Afegir a preferits';
            if (btn.hasAttribute('data-preferits')) btn.textContent = label;
            if (btn.hasAttribute('data-tooltip')) btn.dataset.tooltip = label;
            btn.setAttribute('aria-label', label);


        });
    }

    // PETICIONS AJAX

    /**
     * AjaxController lee ajax_action para decidir qué operación ejecutar.
     * GET envía los datos en la URL y POST los incluye en un FormData.
     * @param {string} action - Operación del servidor, por ejemplo articles_filter.
     * @param {Object} data - Parámetros de la operación.
     * @param {string} method - Método HTTP.
     * @returns {Promise<Object>}
     */
    // Punto común de las llamadas al servidor. action selecciona la operación de AjaxController.
    // La función devuelve una promesa, así que el llamador usa await antes de leer el resultado.
    /**
     * Envía datos al controlador AJAX y decodifica su respuesta.
     * @param {string} action Acción solicitada.
     * @param {Object} [data] Campos de la petición.
     * @param {string} [method] Método HTTP.
     * @returns {Promise<Object>} Respuesta JSON.
     * @throws {Error} Si la petición falla o el cuerpo no contiene JSON válido.
     */
    async function ajax(action, data = {}, method = 'POST') {
        if (method === 'GET') {
            const params = new URLSearchParams({ ajax_action: action, ...data });
            const response = await fetch(`${AJAX_URL}&${params.toString()}`, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            return response.json();
        }

        const formData = new FormData();
        formData.append('ajax_action', action);

        Object.entries(data).forEach(([key, value]) => {
            formData.append(key, value);
        });

        const response = await fetch(AJAX_URL, {
            method: method,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        });
        return response.json();
    }

    // CARRET

    // Un solo listener cubre las tarjetas del servidor y las que sustituye la paginación AJAX.
    document.addEventListener('click', event => {
        const button = event.target.closest('button[data-card-cart], button[data-card-favorite]');
        if (!button || button.disabled) return;
        if (button.dataset.cardCart) {
            window.addToCart(Number(button.dataset.cardCart), 1, button);
        } else {
            window.toggleWishlist(Number(button.dataset.cardFavorite), button);
        }
    });

    /**
     * Añade unidades y comunica el cambio a los paneles.
     * @param {number} articleId ID de la joya.
     * @param {number} [quantity=1] Unidades añadidas.
     * @param {?HTMLElement} [button] Botón que se desactiva durante la petición.
     * @returns {Promise<void>} Fin de la petición.
     */
    window.addToCart = async function(articleId, quantity = 1, button = null) {
        let originalHtml = '';
        if (button) {
            originalHtml = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>';
            button.setAttribute('aria-busy', 'true');
        }

        try {
            const result = await ajax('cart_add', { article_id: articleId, quantity });

            if (result.success) {
                syncCart(result.data.cart, result.data.cart_count);
                showToast(`Afegit al carret: ${result.data.item?.titol || 'Article'}`, 'success', 'cart');
                announce(`Article afegit al carret. Total: ${result.data.cart_count} articles.`);

                window.dispatchEvent(new CustomEvent('cart:updated', { detail: result.data }));
            } else {
                showToast(result.message || 'Error en afegir al carret', 'error');
            }
        } catch (error) {
            console.error('Error addToCart:', error);
            showToast('Error de connexió', 'error');
        } finally {
            if (button) {
                button.disabled = false;
                button.innerHTML = originalHtml || 'Afegir a la cistella';
                button.removeAttribute('aria-busy');
            }
        }
    };

    /**
     * Sustituye la cantidad de una línea.
     * @param {number} articleId ID de la joya.
     * @param {number} quantity Nueva cantidad.
     * @returns {Promise<void>} Fin de la actualización.
     */
    window.updateCartQuantity = async function(articleId, quantity) {
        try {
            const result = await ajax('cart_update', { article_id: articleId, quantity });

            if (result.success) {
                syncCart(result.data.cart, result.data.cart_count);
                showToast('Carret actualitzat', 'success');
                window.dispatchEvent(new CustomEvent('cart:updated', { detail: result.data }));
            } else {
                showToast(result.message || 'Error en actualitzar', 'error');
            }
        } catch (error) {
            console.error('Error updateCartQuantity:', error);
            showToast('Error de connexió', 'error');
        }
    };

    /**
     * Retira una línea y notifica el cambio.
     * @param {number} articleId ID de la joya.
     * @returns {Promise<void>} Fin de la retirada.
     */
    window.removeFromCart = async function(articleId) {
        try {
            const result = await ajax('cart_remove', { article_id: articleId });

            if (result.success) {
                syncCart(result.data.cart, result.data.cart_count);
                showToast('Eliminat del carret', 'info');
                window.dispatchEvent(new CustomEvent('cart:updated', { detail: result.data }));
            } else {
                showToast(result.message || 'Error en eliminar', 'error');
            }
        } catch (error) {
            console.error('Error removeFromCart:', error);
            showToast('Error de connexió', 'error');
        }
    };

    /**
     * La consulta de cesta devuelve count y las modificaciones devuelven cart_count. El llamador selecciona el dato correcto.
     * @param {Object} cart Líneas devueltas por el servidor.
     * @param {number} count Unidades devueltas por la acción.
     * @returns {void}
     */
    function syncCart(cart, count) {
        state.cart = cart || [];
        updateCartBadge(count);
    }

    /**
     * Recupera el estado inicial de la cesta.
     * @returns {Promise<void>} Estado procesado.
     */
    async function loadCart() {
        try {
            const result = await ajax('cart_get', {}, 'GET');
            if (result.success) {
                syncCart(result.data.cart, result.data.count);
            }
        } catch (error) {
            console.error('Error loadCart:', error);
        }
    }

    // WISHLIST / FAVORITS

    // Guarda los ID que ya tienen una petición en curso para evitar enviar dos cambios por doble clic.
    // Cada ID es independiente, de modo que se puede seguir interactuando con otras joyas.
    const pendingFavorites = new Set();
    /**
     * Cambia la pertenencia a favoritos.
     * @param {number} articleId ID de la joya.
     * @param {?HTMLElement} [button] Control que inició el cambio.
     * @returns {Promise<void>} Fin de la petición.
     */
    window.toggleWishlist = async function(articleId, button = null) {
        if (!state.loggedIn) {
            openAuthModal(button);
            return;
        }

        if (pendingFavorites.has(articleId)) return;
        pendingFavorites.add(articleId);
        if (button) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        }

        try {
            const desired = state.wishlist.includes(articleId) ? 'remove' : 'add';
            const result = await ajax('wishlist_toggle', { article_id: articleId, desired });

            if (result.success) {
                state.wishlist = (result.data.wishlist || []).map(Number);
                updateWishlistButtons(state.wishlist);
                updateWishlistBadge(result.data.count);
                const drawer = document.getElementById('wishlist-drawer');
                if (drawer && !drawer.classList.contains('invisible')) {
                    renderWishlistDrawer();
                }
                showToast(
                    result.data.added ? 'Afegit a preferits' : 'Eliminat de preferits',
                    result.data.added ? 'success' : 'info', result.data.added ? 'wishlist' : ''
                );
                window.dispatchEvent(new CustomEvent('wishlist:updated', { detail: result.data }));
            } else if (result.errors && result.errors.code === 'auth_required') {
                state.loggedIn = false;
                updateWishlistBadge(0);
                openAuthModal(button);
            } else {
                showToast(result.message || 'Error', 'error');
            }
        } catch (error) {
            console.error('Error toggleWishlist:', error);
            showToast('Error de connexió', 'error');
        } finally {
            pendingFavorites.delete(articleId);
            if (button) {
                button.disabled = false;
                button.removeAttribute('aria-busy');
            }
        }
    };

    /**
     * Recupera favoritos para marcar las tarjetas.
     * @returns {Promise<void>} Estado procesado.
     */
    async function loadWishlist() {
        if (!state.loggedIn) {
            state.wishlist = [];
            updateWishlistButtons([]);
            updateWishlistBadge(0);
            return;
        }

        try {
            const result = await ajax('wishlist_get', {}, 'GET');
            if (result.success) {
                state.wishlist = (result.data.ids || []).map(Number);
                updateWishlistButtons(state.wishlist);
                updateWishlistBadge(result.data.count ?? state.wishlist.length);
            } else if (result.errors && result.errors.code === 'auth_required') {
                state.loggedIn = false;
                updateWishlistBadge(0);
            }
        } catch (error) {
            console.error('Error loadWishlist:', error);
        }
    }

    const { closeWishlist, closeCart, renderWishlistDrawer, initCartDrawer, initWishlistDrawer } = createShopDrawers({
        state, ajax, escapeHtml, formatPrice, updateWishlistButtons, showToast,
    updateCartBadge, updateWishlistBadge, openAuthModal
    });

    const { loadArticles } = createShopCatalog({
        state, ajax, escapeHtml, formatPrice, updateWishlistButtons, showToast, announce
    });


    document.addEventListener('DOMContentLoaded', async () => {
        // Carregar carret i wishlist (els articles inicials ja els pinta PHP)
        loadCart();
        loadWishlist();
        window.addEventListener('pageshow', event => {
            if (event.persisted) { loadCart(); loadWishlist(); }
        });

        // Configurar cerca amb debounce
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    applyFilters({ search: e.target.value });
                }, 300);
            });
        }

        // Configurar ordenació (checkboxes excloents)
        const sortCheckboxes = document.querySelectorAll('input[name="sort"]');
        const initialSort = document.querySelector('input[name="sort"]:checked');
        if (initialSort) {
            state.currentFilters.sort = initialSort.dataset.sort;
            state.currentFilters.order = initialSort.dataset.order;
        }
        sortCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', (e) => {
                if (e.target.checked) {
                    sortCheckboxes.forEach(cb => {
                        if (cb !== e.target) cb.checked = false;
                    });
                    const sort = e.target.dataset.sort || 'id';
                    const order = e.target.dataset.order || 'DESC';
                    applyFilters({ sort, order });
                } else if (!document.querySelector('input[name="sort"]:checked')) {
                    // Evita que quedi tota l'ordenació desactivada.
                    e.target.checked = true;
                }
            });
        });

        // Configurar el desplegable de categories
        const filterToggle = document.getElementById('filter-toggle');
        const categoryFilters = document.getElementById('category-filters');
        if (filterToggle && categoryFilters) {
            /**
             * Cierra los filtros de la tienda.
             * @returns {void}
             */
            const closeFilters = () => {
                categoryFilters.classList.add('hidden');
                filterToggle.setAttribute('aria-expanded', 'false');
            };

            filterToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                const opening = categoryFilters.classList.contains('hidden');
                categoryFilters.classList.toggle('hidden');
                filterToggle.setAttribute('aria-expanded', String(opening));
            });

            categoryFilters.addEventListener('click', (e) => e.stopPropagation());
            document.addEventListener('click', closeFilters);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeFilters();
            });
        }

        // Configurar filtres de categoria (tag toggles - radio buttons)
        document.querySelectorAll('input[name="category-filter"]').forEach(radio => {
            radio.addEventListener('change', (e) => {
                if (e.target.checked) {
                    applyFilters({ category: e.target.value });
                    if (categoryFilters) {
                        categoryFilters.classList.add('hidden');
                        filterToggle.setAttribute('aria-expanded', 'false');
                    }
                }
            });
        });

        // Configurar selector de quantitat per pàgina (evitant submit tradicional)
        const limitSelect = document.getElementById('qt_pagines_select');
        if (limitSelect) {
            state.currentFilters.limit = parseInt(limitSelect.value, 10) || 6;
            limitSelect.addEventListener('change', (e) => {
                e.preventDefault();
                applyFilters({ limit: parseInt(e.target.value, 10) || 6 });
            });
        }

        // PHP genera los primeros enlaces. Escuchamos los clics en el contenedor para que también funcionen los enlaces nuevos.
        // Cada enlace indica la página de destino en data-page.
        const initialNav = document.getElementById('pagination-nav');
        if (initialNav) {
            initialNav.addEventListener('click', (e) => {
                const link = e.target.closest('[data-page]');
                if (!link) return;
                e.preventDefault();
                state.currentPage = Number(link.dataset.page);
                loadArticles();
            });
        }

        // Inicialitzar tooltips accessibles amb delegació d'esdeveniments
        initAccessibleTooltips();

        // Inicialitzar calaix del carret (crida directa dins l'IIFE)
        initCartDrawer();

        // Inicialitzar calaix dels preferits
        initWishlistDrawer();

        // Inicialitzar modal d'inici de sessió per als preferits
        initAuthModal();
    });

    // TOOLTIPS ACCESSIBLES (DELEGACIÓ SEGURA)

    /**
     * Activa las ayudas por foco o puntero.
     * @returns {void}
     */
    function initAccessibleTooltips() {
        let activeTooltip = null;

        /**
         * Retira la ayuda activa.
         * @returns {void}
         */
        function removeTooltip() {
            if (activeTooltip) {
                activeTooltip.remove();
                activeTooltip = null;
            }
        }

        /**
         * Posiciona la ayuda del elemento activo.
         * @param {HTMLElement} target Control con texto de ayuda.
         * @returns {void}
         */
        function showTooltip(target) {
            removeTooltip();
            const label = target.getAttribute('data-tooltip');
            if (!label) return;

            const tooltip = document.createElement('div');
            tooltip.className = 'fixed px-2 py-1 bg-gray-900 text-white text-xs rounded whitespace-nowrap z-50 pointer-events-none shadow-md';
            tooltip.textContent = label;
            tooltip.setAttribute('role', 'tooltip');
            document.body.appendChild(tooltip);

            const rect = target.getBoundingClientRect();
            const tipRect = tooltip.getBoundingClientRect();

            const top = Math.max(8, rect.top - tipRect.height - 6);
            const left = Math.min(
                window.innerWidth - tipRect.width - 8,
                Math.max(8, rect.left + (rect.width - tipRect.width) / 2)
            );

            tooltip.style.top = `${top}px`;
            tooltip.style.left = `${left}px`;
            activeTooltip = tooltip;
        }

        // Només s'activa en elements que tinguin explícitament l'atribut data-tooltip
        document.addEventListener('mouseover', (e) => {
            const target = e.target.closest('[data-tooltip]');
            if (target) showTooltip(target);
        });

        document.addEventListener('mouseout', (e) => {
            if (e.target.closest('[data-tooltip]')) removeTooltip();
        });

        document.addEventListener('focusin', (e) => {
            const target = e.target.closest('[data-tooltip]');
            if (target) showTooltip(target);
        });

        document.addEventListener('focusout', (e) => {
            if (e.target.closest('[data-tooltip]')) removeTooltip();
        });
    }

    // API pública de la tienda para otras páginas.
    window.ShopJS = {
        // product.js usa esta función para abrir el aviso sin duplicar el diálogo.
        openAuthModal,
        addToCart: window.addToCart,
        updateCartQuantity: window.updateCartQuantity,
        removeFromCart: window.removeFromCart,
        toggleWishlist: window.toggleWishlist,
        applyFilters: window.applyFilters,
        loadArticles,
        showToast,
        announce
    };

})();
