<?php
// Prepara el catálogo que se ve al entrar en la tienda. La ficha de una joya concreta se gestiona en ProductController.
// Los cambios de filtros sin recargar la página pasan por el controlador AJAX.
// Si hay un ID se muestra la ficha. En el listado se combinan preferencias, paginación y resumen de pedidos.
// El catálogo público filtra las joyas por disponibilidad.
require_once __DIR__ . '/../../../model/CatalogModel.php';
// Carga las consultas para el resumen de pedidos para la tienda.
require_once __DIR__ . '/../../../model/ShopModel.php';
// Operaciones sobre una joya por su ID.
require_once __DIR__ . '/../../../model/ArticleModel.php';

if (isset($_GET['id'])) {
    // Delega la ficha de una joya concreta en el controlador de producto.
    // El return posterior corta la ejecución de este archivo para que la ficha y el catálogo no se
    // impriman en la misma respuesta.
    require __DIR__ . '/ProductController.php';
    return;
}

// La URL tiene prioridad sobre la cuenta y la cookie del navegador.
/**
 * Determina el tamaño de página según la petición y las preferencias.
 *
 * @param int|null $preferred Tamaño de página preferido o null si no se ha elegido.
 * @return int Número de joyas por página.
 */
function comprovarDades(?int $preferred): int {
    $minArticles = 6;
    $maxArticles = 24;

    if (isset($_GET['qt_pagines'])) {
        $qt = filter_var($_GET['qt_pagines'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minArticles, 'max_range' => $maxArticles]
        ]);

        if ($qt !== false) {
            $articlesQt = $qt;
            setcookie('paginacio', $articlesQt, [
                'expires' => time() + (30 * 24 * 60 * 60),
                'path' => '/',
                // FIX: con Secure=true en HTTP el navegador no guarda la preferencia y el selector de artículos por página no persiste.
                'secure' => (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            return $articlesQt;
        }
        redirect('index.php?action=shop');
    }
    if (in_array($preferred, [6,12,24], true)) return $preferred;
    if (isset($_COOKIE['paginacio'])) {
        $cookieVal = filter_var($_COOKIE['paginacio'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minArticles, 'max_range' => $maxArticles]
        ]);
        if ($cookieVal !== false) {
            return $cookieVal;
        }
    }

    return $minArticles;
}

$isLoggedIn = !empty($_SESSION['user_id']);
$shopUserName = trim((string) ($_SESSION['user_nom'] ?? '')) ?: 'Usuari';
[$shopInProgress, $shopLatestOrder] = $isLoggedIn
    ? shopOrderSummary((int) $_SESSION['user_id'])
    : [0, null];

$paginationParams = $_GET;
// Lee las opciones de ordenación que comparten el catálogo y las preferencias de la cuenta.
require_once __DIR__ . '/../../../config/shop_orders.php';
// Datos del perfil del cliente.
require_once __DIR__ . '/../../../model/AccountModel.php';
$preferences = $isLoggedIn ? clientProfile((int) $_SESSION['user_id']) : [];
$selectedOrder = $preferences['ordre_botiga'] ?? 'new';
if (!isset(SHOP_ORDERS[$selectedOrder])) $selectedOrder = 'new';
[, $sortColumn, $sortDirection] = SHOP_ORDERS[$selectedOrder];
$aPerPagina = comprovarDades($preferences['joies_pagina'] ?? null);
$result = \App\Services\Catalog::page([
    'page' => $_GET['p'] ?? 1, 'limit' => $aPerPagina,
    'sort' => $sortColumn, 'order' => $sortDirection,
]);
$articles = $result['articles'];
$currentPage = $result['pagination']['page'];
$totalPages = max(1, $result['pagination']['pages']);

\App\Helpers\View::render('shop/ShopView', compact(
    'shopUserName', 'shopInProgress', 'shopLatestOrder', 'isLoggedIn', 'selectedOrder', 'articles', 'aPerPagina', 'currentPage', 'totalPages', 'paginationParams'
));
