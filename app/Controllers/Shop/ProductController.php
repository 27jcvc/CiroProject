<?php
// Prepara los datos de una joya para ProductView. El ID de la URL identifica el artículo y el modelo comprueba su visibilidad.
// La ficha combina una joya visible, su galería, la talla guardada y hasta cuatro sugerencias.
// FILTER_VALIDATE_INT rechaza valores como 12abc que una conversión directa a entero interpretaría
// como el producto 12.
$id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
$product = $id ? getArticleByIdApi($id) : false;
if (!$product) renderSiteError(404);

$sitePage = 'shop';
$pageTitle = \App\Helpers\Format::catalogText($product['titol']);
$loggedIn = !empty($_SESSION['user_id']);
$preferredDiameter = null;
if ($loggedIn && !empty($product['diametres'])) {
    // Datos del perfil del cliente.
    require_once __DIR__ . '/../../../model/AccountModel.php';
    $preferredDiameter = clientProfile((int) $_SESSION['user_id'])['diametre_anell'] ?? null;
}
$category = \App\Services\Jewel::category($product);
$gallery = \App\Services\Jewel::gallery($product);
$related = \App\Services\Jewel::related($id);
\App\Helpers\View::render('shop/ProductView', compact(
    'product', 'id', 'pageTitle', 'sitePage', 'loggedIn', 'gallery', 'category', 'preferredDiameter', 'related'
));
