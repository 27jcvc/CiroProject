<?php
/* Recibir un Article tipado permite usar los mismos métodos de acceso para cada tarjeta sin
   depender de los nombres de las columnas SQL. */
// Genera las tarjetas de la primera carga. Conserva los mismos atributos de acción que shop-catalog.js para que los botones funcionen al paginar.
// Carga la clase que representa una joya con su identificador, nombre, precio y demás datos.
require_once __DIR__ . '/../../model/Article.php';
/**
 * ArticlesPage.php - Renderizado de artículos y paginación de la tienda.
 *
 * Todas las salidas usan htmlspecialchars() para prevenir XSS.
 * Las URLs se generan con http_build_query().
 */

/**
 * Renderiza una tarjeta de artículo con el diseño de la tienda de Figma.
 *
 * @param Article $article Joya que se muestra en la tarjeta.
 * @return string HTML de la tarjeta.
 */
function renderArticleCard(Article $article): string
{
    $id = (int) $article->id();
    $titol = htmlspecialchars(\App\Helpers\Format::catalogText($article->title()), ENT_QUOTES, 'UTF-8');
    $titolAttr = htmlspecialchars(\App\Helpers\Format::catalogText($article->title()), ENT_QUOTES, 'UTF-8');
    $preu = \App\Helpers\Format::price($article->preu());
    $imatge = htmlspecialchars($article->imatge() ?? '', ENT_QUOTES, 'UTF-8');

    $photo = $imatge ? '<img src="' . $imatge . '" alt="' . $titolAttr . '" loading="lazy">' : '';
    $disabled = $article->stock() > 0 ? '' : 'disabled';
    $label = $disabled ? 'Sense estoc' : 'Afegir a la cistella';
    return <<<HTML
            <article class="flex flex-col items-start group" role="listitem" data-article-id="{$id}">
                <div class="w-full aspect-[16/10] bg-colorPrimary rounded-sm overflow-hidden mb-4 relative shadow-md">
                    <a class="jewel-photo" href="?action=shop&amp;id={$id}" aria-label="{$titolAttr}">
                        <span>{$titol}<small>Fotografia pendent</small></span>{$photo}
                    </a>
                    <button type="button"
                        class="absolute top-3 right-3 w-9 h-9 rounded-full bg-white text-colorTitol flex items-center justify-center hover:text-colorPrimary transition-colors cursor-pointer shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2"
                        data-wishlist-id="{$id}"
                        data-wishlist-btn
                        data-tooltip="Afegir a favorits"
                        aria-label="Afegir a preferits: {$titolAttr}"
                        aria-pressed="false"
                    data-card-favorite="{$id}">
                        <span class="commerce-icon commerce-heart" aria-hidden="true"></span>
                    </button>
                </div>
                <button type="button"
                {$disabled} data-card-cart="{$id}"
                    aria-label="Afegir a la cistella: {$titolAttr}"
                    class="bg-colorPrimary hover:bg-colorPrimary-hover text-colorBtnText text-xs md:text-sm px-3 py-1 rounded-md mb-2 transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">
                    {$label}
                </button>
                <h3 class="italic font-medium text-xl md:text-2xl text-colorTitol leading-snug"><a href="?action=shop&amp;id={$id}">{$titol}</a></h3>
                <p class="text-brand-dark italic text-base md:text-lg font-medium mt-1">{$preu}</p>
            </article>
    HTML;
}

/**
 * Renderiza las tarjetas de artículos dentro del grid ya existente en la vista.
 *
 * @param array $articles Colección de joyas que se muestran en la sección.
 * @return void
 */
function renderArticleSection(array $articles): void
{
    foreach ($articles as $article) {
        // getArticles() devuelve objetos Article; getArticlesPaginados() también.
        if (is_array($article)) {
            $article = new Article(
                (int) ($article['id'] ?? 0),
                $article['titol'] ?? '',
                $article['cos'] ?? '',
                $article['preu'] ?? 0,
                $article['imatge'] ?? '',
                1, (int) ($article['stock'] ?? 0)
            );
        }

        if ($article instanceof Article) {
            echo renderArticleCard($article);
        }
    }
}

/**
 * Imprime la barra de paginación completa (selector + navegación) con el
 * diseño de Figma. Los enlaces llevan data-page para que shop.js los
 * intercepte y cargue los artículos por AJAX.
 *
 * @param int $articles_per_pagina Número de joyas por página, por ejemplo 6.
 * @param int $currentPage Página activa, por ejemplo 2.
 * @param int $nPages Total de páginas disponibles.
 * @param array $opt_per_pagina Tamaños que ofrece el selector, por ejemplo [6, 12].
 * @param array $params Filtros y página actuales, por ejemplo ['p' => 1, 'qt_pagines' => 6].
 * @return void
 */
function imprimirPaginacionCompleta(int $articles_per_pagina, int $currentPage, int $nPages, array $opt_per_pagina, array $params): void
{
    if ($articles_per_pagina < 1) {
        $articles_per_pagina = 6;
    } elseif ($articles_per_pagina > max($opt_per_pagina)) {
        $articles_per_pagina = max($opt_per_pagina);
    }

    if ($nPages < 1) {
        $nPages = 1;
    }
    $currentPage = max(1, min($currentPage, $nPages));

    $opcions = array_values(array_unique(array_merge($opt_per_pagina, [$articles_per_pagina])));
    sort($opcions);

    $linkPrevClass = 'bg-transparent text-colorTitol hover:bg-colorPrimary hover:text-colorBtnText border border-colorBorder/60 px-3 py-1.5 rounded-md font-normal transition-colors flex items-center gap-1 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2';
    $linkNextClass = 'bg-colorPrimary hover:bg-colorPrimary-hover text-colorBtnText px-3 py-1.5 rounded-md font-normal transition-colors flex items-center gap-1 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2';
    $linkNumberClass = 'w-8 h-8 bg-colorPrimary hover:bg-colorPrimary-hover text-colorBtnText rounded-md flex items-center justify-center font-medium transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2';

    echo '<section id="pagination-container" class="mt-12 flex flex-col sm:flex-row justify-between items-center gap-4 text-sm">';

    // Selector de cantidad por página (formulario GET de respaldo).
    echo '<div class="relative">';
    echo '<form method="get" action="" class="m-0">';

    foreach ($params as $clau => $valor) {
        if (in_array($clau, ['p', 'qt_pagines']) || is_array($valor)) {
            continue;
        }
        $safeKey = htmlspecialchars((string) $clau, ENT_QUOTES, 'UTF-8');
        $safeVal = htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
        echo '<input type="hidden" name="' . $safeKey . '" value="' . $safeVal . '">';
    }

    echo '<input type="hidden" name="p" value="1">';
    echo '<select name="qt_pagines" id="qt_pagines_select" aria-label="Productes per pàgina" class="appearance-none bg-colorPrimary hover:bg-colorPrimary-hover text-colorBtnText px-4 py-2 pr-9 rounded-lg font-semibold cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">';

    foreach ($opcions as $cantidad) {
        $selected = ((int) $cantidad === $articles_per_pagina) ? ' selected' : '';
        $safeCant = htmlspecialchars((string) $cantidad, ENT_QUOTES, 'UTF-8');
        echo '<option value="' . $safeCant . '"' . $selected . '>' . $safeCant . '</option>';
    }

    echo '</select>';
    echo '<i class="fa-solid fa-chevron-down absolute right-2.5 top-2.5 text-colorBtnText text-[10px] pointer-events-none" aria-hidden="true"></i>';
    echo '</form>';
    echo '</div>';

    echo '<nav id="pagination-nav" class="flex items-center gap-1.5" aria-label="Paginació">';

    // Botón anterior.
    if ($currentPage > 1) {
        $prevUrl = htmlspecialchars(urlPaginacio($params, ['p' => $currentPage - 1]), ENT_QUOTES, 'UTF-8');
        echo '<a href="' . $prevUrl . '" data-page="' . ($currentPage - 1) . '" class="' . $linkPrevClass . '" rel="prev">';
        echo '<i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> Anterior';
        echo '</a>';
    } else {
        echo '<button type="button" class="' . $linkPrevClass . '" disabled aria-disabled="true">';
        echo '<i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> Anterior';
        echo '</button>';
    }

    // Como máximo 3 números de página, centrados en la actual.
    $inici = max(1, $currentPage - 1);
    $final = min($nPages, $inici + 2);
    $inici = max(1, $final - 2);

    for ($i = $inici; $i <= $final; $i++) {
        if ($i === $currentPage) {
            echo '<button type="button" aria-current="page" aria-label="Pàgina ' . $i . ', pàgina actual" class="w-8 h-8 bg-colorPrimary text-colorBtnText rounded-md flex items-center justify-center font-bold ring-2 ring-colorTitol ring-offset-2 ring-offset-colorFons cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">' . $i . '</button>';
        } else {
            $pageUrl = htmlspecialchars(urlPaginacio($params, ['p' => $i]), ENT_QUOTES, 'UTF-8');
            echo '<a href="' . $pageUrl . '" data-page="' . $i . '" class="' . $linkNumberClass . '" aria-label="Anar a la pàgina ' . $i . '">' . $i . '</a>';
        }
    }


    // Botón siguiente.
    if ($currentPage < $nPages) {
        $nextUrl = htmlspecialchars(urlPaginacio($params, ['p' => $currentPage + 1]), ENT_QUOTES, 'UTF-8');
        echo '<a href="' . $nextUrl . '" data-page="' . ($currentPage + 1) . '" class="' . $linkNextClass . '" rel="next">';
        echo 'Següent <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>';
        echo '</a>';
    } else {
        echo '<button type="button" class="' . $linkNextClass . '" disabled aria-disabled="true">';
        echo 'Següent <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>';
        echo '</button>';
    }

    echo '</nav>';
    echo '</section>';
}
/**
 * Al cambiar de página se conservan los filtros que el visitante ya había elegido.
 *
 * @param array $params Filtros y página actuales, por ejemplo ['p' => 1, 'qt_pagines' => 6].
 * @param array $canvis Valores que cambian, por ejemplo ['p' => 2] para ir a la segunda página.
 * @return string Parte del enlace que sigue a la ruta, incluido el signo de interrogación.
 */
function urlPaginacio(array $params, array $canvis): string
{


    foreach ($params as $clau => $valor) {
        if ($valor === '' || is_array($valor)) {
            unset($params[$clau]);
        }
    }

    $params = array_merge($params, $canvis);

    // Construimos la parte que sigue a ? en la URL. Un signo & escrito en la búsqueda se codifica
    // como %26 para no crear otro parámetro.
    return '?' . http_build_query($params);
}
