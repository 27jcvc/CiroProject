<?php
/* El mapa de estados permite traducir el código del último pedido sin modificar el valor que
   emplea el modelo. */
// Página del catálogo. PHP entrega los resultados iniciales y JavaScript actualiza el listado cuando cambian los filtros.
// Reutiliza las funciones que dibujan las tarjetas de joyas y los enlaces de paginación.
require_once __DIR__ . '/ArticlesPage.php';
// App\Helpers\Format identifica la clase que prepara el avatar. ::initials llama a su método
// estático sin crear un objeto. Por ejemplo, Ana Ruiz da AR.
$shopUserInitials = \App\Helpers\Format::initials($shopUserName);

$shopOrderStatusLabels = [
    'pendent' => 'pendent',
    'confirmat' => 'confirmada',
    'enviat' => 'enviada',
    'entregat' => 'lliurat',
    'cancel·lat' => 'cancel·lada',
];
$shopWelcomeMeta = 'Benvingut/da a Ciro · Descobreix les nostres joies';
if ($shopInProgress > 0) {
    $shopWelcomeMeta = 'Tens ' . $shopInProgress . ' comanda' . ($shopInProgress === 1 ? '' : 'es') . ' en curs';
    if ($shopLatestOrder) {
        // STR_PAD_LEFT coloca ceros a la izquierda hasta alcanzar cuatro caracteres. 23 pasa a 0023 y
        // 12345 se mantiene completo.
        $shopWelcomeMeta .= ' · #ORD-' . str_pad((string) $shopLatestOrder['id'], 4, '0', STR_PAD_LEFT)
            . ' ' . ($shopOrderStatusLabels[$shopLatestOrder['estat']] ?? 'en curs');
    }
}
?>
<!DOCTYPE html>
<html lang="ca" class="scroll-smooth motion-reduce:scroll-auto">

<head>
<?php /* El favicon es común a la tienda y a los paneles. */ ?>
    <?php require __DIR__ . '/../shared/Favicon.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ciro - Joieria</title>

    <script src="./public/js/shop-drawers.js?v=<?= assetVersion('js/shop-drawers.js') ?>" defer></script>
    <script src="./public/js/shop-catalog.js?v=<?= assetVersion('js/shop-catalog.js') ?>" defer></script>
    <script src="./public/js/shop.js?v=<?= assetVersion('js/shop.js') ?>" defer></script>
    <link href="./public/src/output.css?v=<?= assetVersion('src/output.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="./public/css/site.css?v=<?= assetVersion('css/site.css') ?>">
<?php /* Estilos y posición del menú de cuenta. */ ?>
    <?php require __DIR__ . '/../shared/AccountAssets.php'; ?>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="./public/css/icons.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400;1,500;1,600&display=swap"
        rel="stylesheet">

    <!-- Accessibilitat: estils que no depenen de recompilar Tailwind -->
    <link rel="stylesheet" href="./public/css/shop.css?v=<?= assetVersion('css/shop.css') ?>">
    <link rel="stylesheet" href="./public/css/commerce.css?v=<?= assetVersion('css/commerce.css') ?>">
</head>

<body class="bg-colorFons min-h-screen flex flex-col justify-between overflow-x-hidden"
    data-logged-in="<?= !empty($viewer['id']) ? '1' : '0' ?>">
    <!-- Enllaç per saltar al contingut (primer element en tabular) -->
    <a href="#contingut-principal" class="skip-link">
        Saltar al contingut principal
    </a>

<?php /* Inserta la navegación común de la tienda en este punto de la página. */ ?>
    <?php $sitePage = 'shop'; require __DIR__ . '/../shared/Header.php'; ?>

    <!-- CONTINGUT PRINCIPAL (CONTROLS I BOTIGA) -->
    <main id="contingut-principal" tabindex="-1"
        class="flex-grow p-4 md:p-8 lg:p-10 max-w-7xl mx-auto w-full focus:outline-none">

        <h1 class="visually-hidden">Ciro - Catàleg de joieria</h1>

        <?php if ($isLoggedIn): ?>
            <!-- BENVINGUDA DEL CLIENT AMB SESSIÓ -->
            <section class="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-xl bg-colorPrimary px-5 py-4 text-colorFons"
                aria-label="Benvinguda">
                <div class="flex min-w-0 items-center gap-4">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-colorFons text-sm font-bold text-colorPrimary"><?= htmlspecialchars($shopUserInitials) ?></span>
                    <div class="min-w-0">
                        <p class="truncate text-xl font-medium italic leading-tight md:text-2xl">Hola, <?= htmlspecialchars($shopUserName) ?></p>
                        <p class="mt-0.5 text-[11px] leading-snug text-colorFons/85"><?= htmlspecialchars($shopWelcomeMeta) ?></p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="index.php?action=client&client_page=orders"
                        class="rounded-md bg-colorFons px-4 py-2 text-xs font-medium text-colorPrimary transition-colors hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-colorFons focus-visible:ring-offset-2 focus-visible:ring-offset-colorPrimary">Les meves comandes</a>
                    <a href="index.php?action=client&client_page=favorites"
                        class="rounded-md border border-colorFons/70 px-4 py-2 text-xs font-medium text-colorFons transition-colors hover:bg-colorFons/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-colorFons focus-visible:ring-offset-2 focus-visible:ring-offset-colorPrimary">Preferits</a>
                    <a href="index.php?action=client&client_page=addresses"
                        class="rounded-md border border-colorFons/70 px-4 py-2 text-xs font-medium text-colorFons transition-colors hover:bg-colorFons/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-colorFons focus-visible:ring-offset-2 focus-visible:ring-offset-colorPrimary">Adreces</a>
                </div>
            </section>
        <?php endif; ?>

        <!-- BARRA DE FILTRES I CERCA -->
        <div class="flex flex-col md:flex-row gap-4 justify-between items-stretch md:items-center mb-8">

            <!-- Esquerra: menú de filtres + cercador -->
            <div class="flex items-center gap-3">
                <div class="relative shrink-0">
                    <button type="button" id="filter-toggle"
                        class="bg-colorPrimary hover:bg-colorPrimary-hover text-colorBtnText w-10 h-10 rounded-full flex items-center justify-center transition-colors text-sm cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2"
                        aria-label="Filtres" aria-haspopup="true" aria-expanded="false" aria-controls="category-filters">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>

                    <!-- Filtres de categoria (desplegable) -->
                    <div id="category-filters"
                        class="hidden absolute left-0 top-full mt-2 z-30 w-64 bg-white border border-colorLine rounded-xl shadow-lg p-4"
                        role="group" aria-label="Filtres per categoria">
                        <p class="text-xs font-semibold uppercase tracking-wide text-colorSubtitol mb-3">Categories</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="tag-toggle cursor-pointer">
                                <input type="radio" name="category-filter" value="all" class="tag-toggle-input visually-hidden" checked aria-label="Totes les categories">
                                <span class="tag-toggle-label">Totes</span>
                            </label>
                            <label class="tag-toggle cursor-pointer">
                                <input type="radio" name="category-filter" value="anells" class="tag-toggle-input visually-hidden" aria-label="Anells">
                                <span class="tag-toggle-label">Anells</span>
                            </label>
                            <label class="tag-toggle cursor-pointer">
                                <input type="radio" name="category-filter" value="collarets" class="tag-toggle-input visually-hidden" aria-label="Collarets">
                                <span class="tag-toggle-label">Collarets</span>
                            </label>
                            <label class="tag-toggle cursor-pointer">
                                <input type="radio" name="category-filter" value="pendents" class="tag-toggle-input visually-hidden" aria-label="Pendents">
                                <span class="tag-toggle-label">Pendents</span>
                            </label>
                            <label class="tag-toggle cursor-pointer">
                                <input type="radio" name="category-filter" value="polseres" class="tag-toggle-input visually-hidden" aria-label="Polseres">
                                <span class="tag-toggle-label">Polseres</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="relative flex-grow sm:flex-grow-0">
                    <input type="search" placeholder="Cerca" id="search-input" aria-label="Cercar productes" autocomplete="off"
                        class="bg-colorPrimary text-colorBtnText placeholder-colorBtnText/70 text-xs rounded-full px-4 py-2 pr-8 w-full sm:w-32 focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">
                    <i class="fa-solid fa-magnifying-glass absolute right-3 top-2.5 text-colorBtnText/70 text-xs"
                        aria-hidden="true"></i>
                </div>
            </div>

            <!-- Dreta: botons d'ordenació (checkboxes exclusius) -->
            <fieldset class="flex flex-wrap items-center gap-2 text-sm md:ml-auto">
                <legend class="visually-hidden">Ordenar per</legend>
                <?php foreach (SHOP_ORDERS as $key => [$title, $column, $direction]): ?>
                    <label class="cursor-pointer sort-option group/sort">
                        <input type="checkbox" name="sort" value="<?= $key ?>" data-sort="<?= $column ?>" data-order="<?= $direction ?>"
                               class="peer visually-hidden" <?= $selectedOrder === $key ? 'checked' : '' ?>>
                        <span class="bg-colorPrimary text-colorBtnText hover:bg-colorPrimary-hover peer-checked:bg-colorTitol peer-checked:hover:bg-colorTitol px-3 py-1.5 rounded-md font-normal transition-colors inline-flex items-center gap-1.5">
                            <i class="sort-check fa-solid fa-check text-xs hidden" aria-hidden="true"></i><?= $title ?>
                        </span>
                    </label>
                <?php endforeach ?>
            </fieldset>
        </div>

        <h2 class="visually-hidden">Productes</h2>

        <!-- GRAELLA DE PRODUCTES (3 COLUMNES A ESCRIPTORI) -->
        <div id="articles-container">
            <!-- Loader -->
            <div id="articles-loader" class="flex justify-center py-12" hidden>
                <div class="flex items-center gap-3 text-colorPrimary">
                    <i class="fa-solid fa-spinner fa-spin text-2xl" aria-hidden="true"></i>
                    <span>Carregant articles...</span>
                </div>
            </div>

            <!-- Grid de articles -->
            <div id="articles-grid" role="list" aria-label="Catàleg de joies" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-10">
                <?php renderArticleSection($articles); ?>
            </div>
        </div>

        <?php imprimirPaginacionCompleta($aPerPagina, $currentPage, $totalPages, [6, 12, 24], $paginationParams); ?>
    </main>

    <footer class="w-full border-t border-colorBorder mt-12 pt-12 pb-8 px-6 md:px-12">
        <div class="max-w-7xl mx-auto">

            <!-- Graella de 4 columnes -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8 mb-12 text-xs md:text-sm">

                <!-- Columna 1: Atenció al Client -->
                <section class="space-y-3">
                    <h3 class="font-normal text-base md:text-lg text-colorTitol mb-3">Atenció al Client</h3>
                    <ul class="space-y-2 text-colorSubtitol text-sm">
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Preguntes Freqüents (FAQ)</a></li>
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Seguiment de comandes</a></li>
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Política de devolucions i reemborsaments</a></li>
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Informació d'enviaments i terminis de lliurament</a></li>
                        <li class="pt-1"><a href="#" class="hover:text-colorPrimary-hover transition-colors leading-relaxed block">Contacte: Correu de suport, telèfon o accés directe a WhatsApp/Xat.</a></li>
                    </ul>
                </section>

                <!-- Columna 2: Confiança i Seguretat -->
                <section class="space-y-3">
                    <h3 class="font-normal text-base md:text-lg text-colorTitol mb-3">Confiança i Seguretat</h3>
                    <ul class="space-y-2 text-colorSubtitol text-sm">
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Mètodes de pagament acceptats</a></li>
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Empreses de transport</a></li>
                    </ul>
                </section>

                <!-- Columna 3: Informació Legal i Corporativa -->
                <section class="space-y-3">
                    <h3 class="font-normal text-base md:text-lg text-colorTitol mb-3">Informació Legal i Corporativa</h3>
                    <ul class="space-y-2 text-colorSubtitol text-sm">
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Termes i condicions</a></li>
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Política de privacitat i Avís legal</a></li>
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Configuració / Política de cookies</a></li>
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Sobre nosaltres / La nostra història</a></li>
                    </ul>
                </section>

                <!-- Columna 4: Navegació i Localització -->
                <section class="space-y-3">
                    <h3 class="font-normal text-base md:text-lg text-colorTitol mb-3">Navegació i Localització</h3>
                    <ul class="space-y-2 text-colorSubtitol text-sm">
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Selector d'idioma i moneda</a></li>
                        <li><a href="#" class="hover:text-colorPrimary-hover transition-colors">Cercador de botigues físiques</a></li>
                    </ul>
                </section>

            </div>

            <!-- Mapa del lloc: segona via de navegació cap a les pàgines del lloc -->
            <nav aria-label="Mapa del lloc" class="pt-6 border-t border-colorBorder/60">
                <h3 class="font-normal text-base md:text-lg text-colorTitol mb-3">Mapa del lloc</h3>
                <ul class="flex flex-wrap gap-4 text-sm text-colorSubtitol">
                    <li><a href="index.php?action=home" class="hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">Inici</a></li>
                    <li><a href="index.php?action=shop" class="hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">Botiga</a></li>
                    <?php if ($isLoggedIn): ?>
                        <li><a href="index.php?action=client&client_page=orders" class="hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">El meu compte</a></li>
                        <li><a href="index.php?action=logout" class="hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">Tancar sessió</a></li>
                    <?php else: ?>
                        <li><a href="index.php?action=login" class="hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">Inici de sessió</a></li>
                        <li><a href="index.php?action=register" class="hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">Crear compte</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <!-- Línia inferior del peu -->
            <div class="mt-12 pt-6 border-t border-colorBorder/60 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-brand-muted">
                <p class="text-colorTitol">© 2026 Ciro. Tots els drets reservats.</p>

                <!-- Icones de xarxes socials -->
                <ul class="flex items-center space-x-4 text-base text-colorTitol">
                    <li><a href="#" class="hover:text-colorPrimary-hover transition-colors" aria-label="X / Twitter"><i class="fa-brands fa-x-twitter" aria-hidden="true"></i></a></li>
                    <li><a href="#" class="hover:text-colorPrimary-hover transition-colors" aria-label="Instagram"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a></li>
                    <li><a href="#" class="hover:text-colorPrimary-hover transition-colors" aria-label="YouTube"><i class="fa-brands fa-youtube" aria-hidden="true"></i></a></li>
                    <li><a href="#" class="hover:text-colorPrimary-hover transition-colors" aria-label="LinkedIn"><i class="fa-brands fa-linkedin" aria-hidden="true"></i></a></li>
                </ul>
            </div>

        </div>
    </footer>

<?php /* __DIR__ es la carpeta de ShopView.php (view/shop). El punto une esa ruta con el texto de la derecha.
   ../ sube a view y shared/Drawers.php señala el archivo que PHP ejecuta aquí mediante require.
   Inserta los paneles de cesta y favoritos y el aviso de acceso antes de cerrar la página. */ ?>
    <?php require __DIR__ . '/../shared/Drawers.php'; ?>
</body>
</html>
