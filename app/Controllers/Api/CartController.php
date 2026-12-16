<?php
// Gestiona las peticiones de la cesta. El ID identifica la joya y la cantidad indica cuántas unidades se quieren gestionar.
use App\Services\Cart;

// Conserva las claves JSON que consume public/js/shop.js.
// La consulta de la cesta se admite por GET. Las operaciones que cambian cantidades requieren
// POST.
if ($action !== 'cart_get' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    ajaxError('Mètode no permès', 405);
}
if ($action === 'cart_get') {
    $cart = $_SESSION['cart'] ?? [];
    ajaxSuccess(['cart' => array_values($cart), 'count' => Cart::count($cart), 'total' => Cart::total($cart)]);
}
if ($action === 'cart_clear') {
    $_SESSION['cart'] = [];
    ajaxSuccess(['cart' => [], 'count' => 0, 'total' => 0], 'S’ha buidat la cistella');
}

$id = filter_var($_POST['article_id'] ?? '', FILTER_VALIDATE_INT);
if (!$id) ajaxError('Identificador d’article no vàlid', 400);
try {
    if ($action === 'cart_add') {
        Cart::add($id, max(1, (int) ($_POST['quantity'] ?? 1)));
    } elseif ($action === 'cart_update') {
        if (!isset($_SESSION['cart'][$id])) ajaxError('L’article no és a la cistella', 404);
        Cart::setQuantity($id, max(0, (int) ($_POST['quantity'] ?? 0)));
    } else {
        Cart::setQuantity($id, 0);
    }
} catch (DomainException $e) {
    ajaxError($e->getMessage(), $e->getCode());
}

$cart = $_SESSION['cart'] ?? [];
$summary = ['cart_count' => Cart::count($cart), 'cart_total' => Cart::total($cart)];
if ($action === 'cart_add') {
    ajaxSuccess($summary + ['item' => $cart[$id]], 'Article afegit a la cistella');
}
ajaxSuccess($summary + ['cart' => array_values($cart)],
    $action === 'cart_update' ? 'Cistella actualitzada' : 'Article eliminat de la cistella');
