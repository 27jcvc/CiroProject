<?php
// Entrada del panel de cliente. La sección solicitada determina qué controlador prepara el contenido dentro de ClientLayout.
// Verifica el acceso y el formulario antes de delegar. Cada sección devuelve los datos de su vista.
/**
 * ClientController.php - Controlador del panel de cliente
 *
 * @package ProjectCiro\Controllers\Client
 */

// Consultas de usuarios y sesiones recordadas.
require_once __DIR__ . '/../../../model/UserModel.php';
// Operaciones sobre una joya por su ID.
require_once __DIR__ . '/../../../model/ArticleModel.php';

// Verificar que el usuario ha iniciado sesión
if (empty($_SESSION['user_id'])) {
    // Guardar la URI completa conserva la sección y sus parámetros cuando el visitante vuelve tras
    // identificarse.
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? 'index.php?action=client&client_page=orders';
    redirect('index.php?action=login');
}

// Todos los formularios del panel pasan por esta comprobación antes de cargar su controlador.
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && (empty($_SESSION['csrf_token']) || !is_string($_POST['csrf_token'] ?? null)
        || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']))) {
    renderSiteError(403);
}

$clientPage = $_GET['client_page'] ?? 'orders';

// La pàgina d'inici del compte és "Les meves comandes" (disseny de Figma). El dashboard antic es redirigeix.
if ($clientPage === 'dashboard') {
    redirect('index.php?action=client&client_page=orders');
}

// La vista de botiga del client és la botiga real, no una maqueta dins del panell.
if ($clientPage === 'shop') {
    redirect('index.php?action=shop');
}

// Las rutas resuelven nombres de archivo solo desde este mapa.
$pages = [
    'orders' => 'Orders',
    'order_detail' => 'OrderDetail',
    'cart' => 'Cart',
    'favorites' => 'Favorites',
    'addresses' => 'Addresses',
    'payments' => 'Payments',
    'settings' => 'Settings',
    'preferences' => 'Preferences',
];
if ($clientPage === 'settings' && in_array($_GET['settings_action'] ?? '', ['notifications', 'privacy'], true)) {
    redirect('index.php?action=client&client_page=preferences');
}
$currentPage = $clientPage;
$userName = $_SESSION['user_nom'] ?? 'Usuari';
$userEmail = $_SESSION['user_email'] ?? '';

// Estas dos vistas incluyen su propia plantilla. Las demás comparten ClientLayout.
$standalone = ['cart_sidebar' => 'CartSidebar', 'cart_empty' => 'CartEmpty'];
if (!is_string($clientPage)) renderSiteError(404);
if (!isset($standalone[$clientPage])) {
    if (!isset($pages[$clientPage])) renderSiteError(404);
    $section = $pages[$clientPage];
    // El controlador de la sección devuelve los datos para su vista. Por ejemplo, Orders selecciona
    // OrdersController.php.
    $data = require __DIR__ . '/' . $section . 'Controller.php';
}

// Calculamos los contadores después de procesar la sección para reflejar los cambios del carrito y de favoritos.
$cartCount = \App\Services\Cart::count($_SESSION['cart'] ?? []);
// Carga las consultas para la relación entre usuarios y joyas favoritas.
require_once __DIR__ . '/../../../model/FavoritesModel.php';
$_SESSION['wishlist'] = clientFavoriteIds((int) $_SESSION['user_id']);
$wishlistCount = count($_SESSION['wishlist']);

// Al consumir el aviso se borra de la sesión para que no reaparezca al recargar.
$clientFlash = $_SESSION['client_flash'] ?? null;
unset($_SESSION['client_flash']);

$layout = compact('currentPage', 'userName', 'userEmail', 'cartCount', 'wishlistCount', 'clientFlash');
if (isset($standalone[$clientPage])) {
    \App\Helpers\View::render('client/' . $standalone[$clientPage], $layout);
    return;
}

// Cada controlador de sección devuelve únicamente el contrato de su plantilla.
$layout['clientContent'] = \App\Helpers\View::capture('client/Client' . $section, $data + compact('userName'));
\App\Helpers\View::render('client/ClientLayout', $layout);
