<?php
// Prepara la página de la cesta dentro del panel del cliente. El panel lateral de la tienda se actualiza mediante la API y shop-drawers.js.
// Convierte líneas antiguas y actuales en cantidades por ID antes de consultar los precios.

// Carga las consultas para el resumen de la cesta de la cuenta.
require_once __DIR__ . '/../../../model/CartModel.php';
// Aplicar quantity a un solo array conserva los ID como claves. El modelo los usa para buscar los
// precios.
[$cartItems, $subtotal, $shipping, $total] = clientCartSummary(array_map([\App\Services\Cart::class, 'quantity'], $_SESSION['cart'] ?? []));

return compact('cartItems', 'subtotal', 'shipping', 'total');
