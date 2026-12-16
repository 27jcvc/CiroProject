<?php
// Distribuye la petición a partir de las rutas configuradas. El controlador de destino prepara los datos de la página.
// Ningún parámetro de la URL se usa como nombre de archivo sin pasar por el mapa.
// El archivo devuelve el mapa de acciones y alias. La asignación guarda ese array en $routes.
$routes = require __DIR__ . '/../../config/routes.php';
$action = $_GET['action'] ?? 'home';
// Una URL con action[] produce un array. Comprobar el tipo antes de consultar el mapa evita usarlo
// como clave.
if (!is_string($action)) renderSiteError(404);

// Compatibilidad con formularios antiguos que enviaban action dos veces.
if (isset($_GET['admin_page']) && in_array($action, ['create','store','edit','update','delete','view'], true)) {
    $_GET['admin_action'] = $action;
    $action = 'admin';
}
$action = $routes['aliases'][$action] ?? $action;
$controller = $routes['actions'][$action] ?? null;
if (!$controller) renderSiteError(404);
// Ejecuta el controlador elegido por el mapa de rutas. Para shop se carga Shop/ShopController.php.
require __DIR__ . '/' . $controller . '.php';
