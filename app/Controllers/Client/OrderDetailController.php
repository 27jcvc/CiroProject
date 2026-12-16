<?php
// Prepara un pedido concreto para el cliente. El identificador del pedido selecciona la compra y el de sesión identifica al cliente.
// Un pedido ajeno y uno inexistente conducen a la misma pantalla de error.

// Pedidos y artículos de la cuenta actual.
require_once __DIR__ . '/../../../model/ClientOrdersModel.php';
$userId = (int) $_SESSION['user_id'];
$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
// Pasar también el usuario permite restringir la consulta a sus pedidos aunque cambie el ID en la
// URL.
[$order, $items] = clientOrderDetail($userId, $orderId);

if (!$order) renderSiteError(404);

return compact('order', 'items');
