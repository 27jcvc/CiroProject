"use strict"; // Actualiza filtros, resultados y paginación sin recargar la tienda.
/**
 * Conecta el listado con los filtros y el transporte de la tienda.
 * @param {Object} dependencies Estado, ajax, funciones de formato, favoritos y avisos.
 * @returns {Object} Interfaz con loadArticles.
 */
function createShopCatalog({
    state, ajax, escapeHtml, formatPrice, updateWishlistButtons, showToast, announce
}) {

    // FILTRAT, CERCA I PAGINACIÓ D'ARTICLES

    /**
     * Actualiza las tarjetas y la paginación con la misma respuesta del servidor.
     */
    // append permite añadir resultados al final o sustituir los actuales al cambiar de filtro.
    /**
     * Carga una página con los filtros vigentes.
     * @param {boolean} [append=false] Añade al listado en lugar de sustituirlo.
     * @returns {Promise<void>} Termina cuando se procesa la respuesta.
     */
    async function loadArticles(append = false) {
        const container = document.getElementById('articles-grid');
        const loader = document.getElementById('articles-loader');
        const pagination = document.getElementById('pagination-container');

        if (!container) return;

        if (loader) loader.hidden = false;
        if (!append) container.innerHTML = '';

        try {
            const params = {
                page: state.currentPage,
                limit: state.currentFilters.limit,
                search: state.currentFilters.search,
                sort: state.currentFilters.sort,
                order: state.currentFilters.order,
                price_min: state.currentFilters.priceMin,
                price_max: state.currentFilters.priceMax,
                category: state.currentFilters.category
            };

            // Esperar la respuesta permite usar los resultados y el número de páginas de la misma consulta sin
            // bloquear la interfaz.
            const result = await ajax('articles_filter', params, 'GET');

            if (result.success) {
                renderArticles(result.data.articles || [], append);

                if (pagination && result.data.pagination) {
                    renderPagination(result.data.pagination);
                }

                updateWishlistButtons(state.wishlist);
                announce(`${(result.data.articles || []).length} articles carregats.`);
            } else {
                showToast(result.message || 'Error en carregar articles', 'error');
            }
        } catch (error) {
            console.error('Error loadArticles:', error);
            showToast('Error de connexió en carregar articles', 'error');
        } finally {
            if (loader) loader.hidden = true;
        }
    }

    /**
     * Crea las tarjetas de las joyas recibidas.
     * @param {Object[]} articles Fichas devueltas por la tienda.
     * @param {boolean} [append=false] Conserva las tarjetas anteriores.
     * @returns {void}
     */
    function renderArticles(articles, append = false) {
        const container = document.getElementById('articles-grid');
        if (!container) return;

        if (!articles.length && !append) {
            container.innerHTML = '<p class="col-span-full text-center text-colorSubtitol py-8">No s\'han trobat articles amb aquests filtres.</p>';
            return;
        }

        const html = articles.map(article => {
            const articleId = Number(article.id);
            const isFav = state.wishlist.includes(articleId);
            const price = Number(article.preu) || 0;
            const titol = escapeHtml(article.titol);
            const favLabel = isFav ? 'Treure de preferits' : 'Afegir a preferits';

            return `
                <article class="flex flex-col items-start group" role="listitem" data-article-id="${articleId}">
                    <div class="w-full aspect-[16/10] bg-colorPrimary rounded-sm overflow-hidden mb-4 relative shadow-md">
                        <a class="jewel-photo" href="?action=shop&amp;id=${articleId}" aria-label="${titol}">
                            <span>${titol}<small>Fotografia pendent</small></span>
                            ${article.imatge ? '<img src="' + escapeHtml(article.imatge) + '" alt="' + titol + '" loading="lazy">' : ''}
                        </a>
                        <button type="button"
                            class="absolute top-3 right-3 w-9 h-9 rounded-full bg-white text-colorTitol flex items-center justify-center hover:text-colorPrimary transition-colors cursor-pointer shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2"
                            data-wishlist-id="${articleId}"
                            data-wishlist-btn
                            data-tooltip="${favLabel}"
                            aria-label="${favLabel}: ${titol}"
                            aria-pressed="${isFav}"
                            data-card-favorite="${articleId}">
                            <span class="commerce-icon commerce-heart" aria-hidden="true"></span>
                        </button>
                    </div>
                    <button type="button"
                        ${Number(article.stock) > 0 ? '' : 'disabled'} data-card-cart="${articleId}"
                        aria-label="Afegir a la cistella: ${titol}"
                        class="bg-colorPrimary hover:bg-colorPrimary-hover text-colorBtnText text-xs md:text-sm px-3 py-1 rounded-md mb-2 transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">
                        ${Number(article.stock) > 0 ? 'Afegir a la cistella' : 'Sense estoc'}
                    </button>
                    <h3 class="italic font-medium text-xl md:text-2xl text-colorTitol leading-snug"><a href="?action=shop&amp;id=${articleId}">${titol}</a></h3>
                    <p class="text-brand-dark italic text-base md:text-lg font-medium mt-1">${formatPrice(price)}</p>
                </article>
            `;
        }).join('');

        if (append) {
            container.insertAdjacentHTML('beforeend', html);
        } else {
            container.innerHTML = html;
        }
    }

    /**
     * Representa los controles para cambiar de página.
     * @param {Object} pagination Página, límite, total y número de páginas.
     * @returns {void}
     */
    function renderPagination(pagination) {
        const navContainer = document.getElementById('pagination-nav');
        if (!navContainer) return;

        const page = Number(pagination.page) || 1;
        const pages = Number(pagination.pages) || 1;

        if (pages <= 1) {
            navContainer.innerHTML = '';
            return;
        }

        const prevClass = 'bg-transparent text-colorTitol hover:bg-colorPrimary hover:text-colorBtnText border border-colorBorder/60 px-3 py-1.5 rounded-md font-normal transition-colors flex items-center gap-1 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2';
        const nextClass = 'bg-colorPrimary hover:bg-colorPrimary-hover text-colorBtnText px-3 py-1.5 rounded-md font-normal transition-colors flex items-center gap-1 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2';
        const numberClass = 'w-8 h-8 bg-colorPrimary hover:bg-colorPrimary-hover text-colorBtnText rounded-md flex items-center justify-center font-medium transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2';

        let navHtml = '';

        // Botó Anterior
        if (page > 1) {
            navHtml += `
                <a href="#" data-page="${page - 1}" class="${prevClass}" rel="prev">
                    <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> Anterior
                </a>`;
        } else {
            navHtml += `
                <button type="button" class="${prevClass}" disabled aria-disabled="true">
                    <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> Anterior
                </button>`;
        }

        // Nombres de pàgina
        let start = Math.max(1, page - 1);
        let end = Math.min(pages, start + 2);
        start = Math.max(1, end - 2);

        for (let i = start; i <= end; i++) {
            if (i === page) {
                navHtml += `<button type="button" aria-current="page" aria-label="Pàgina ${i}, pàgina actual"
                    class="w-8 h-8 bg-colorPrimary text-colorBtnText rounded-md flex items-center justify-center font-bold ring-2 ring-colorTitol ring-offset-2 ring-offset-colorFons cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">${i}</button>`;
            } else {
                navHtml += `
                    <a href="#" data-page="${i}" class="${numberClass}" aria-label="Anar a la pàgina ${i}">${i}</a>`;
            }
        }

        // Punts suspensius i última pàgina
        if (end < pages) {
            navHtml += `<span class="px-2 h-8 bg-colorPrimary text-colorBtnText rounded-md flex items-center justify-center font-medium" aria-hidden="true">...</span>
                <a href="#" data-page="${pages}" class="${numberClass}" aria-label="Anar a la pàgina ${pages}">${pages}</a>`;
        }

        // Botó Següent
        if (page < pages) {
            navHtml += `
                <a href="#" data-page="${page + 1}" class="${nextClass}" rel="next">
                    Següent <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                </a>`;
        } else {
            navHtml += `
                <button type="button" class="${nextClass}" disabled aria-disabled="true">
                    Següent <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                </button>`;
        }

        navContainer.innerHTML = navHtml;
    }

    /**
     * Al cambiar un filtro volvemos a la primera página porque la anterior puede quedar fuera de los nuevos resultados.
     * @param {Object} filters Campos que sustituyen a los actuales.
     * @returns {void}
     */
    window.applyFilters = function(filters) {
        state.currentFilters = { ...state.currentFilters, ...filters };
        state.currentPage = 1;
        loadArticles();
    };
    return { loadArticles };
}
