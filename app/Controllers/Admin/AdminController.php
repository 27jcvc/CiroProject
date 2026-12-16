<?php
// Todos los módulos administrativos comparten esta comprobación de acceso.
// La sesión conserva la identidad entre peticiones. Si aún no hay usuario,
// redirigimos al acceso y detenemos la ejecución antes de cargar el módulo.
if (empty($_SESSION['user_id'])) {
    redirect('index.php?action=login');
}
// Un cliente identificado también tiene user_id, pero su rol no autoriza el panel.
// La sesión identifica a la persona. El rol determina si puede entrar en las secciones
// administrativas.
if (($_SESSION['user_rol'] ?? '') !== 'admin') renderSiteError(403);

$modules = [
    'dashboard' => DashboardController::class,
    'products' => ProductsController::class,
    'clients' => ClientsController::class,
    'orders' => OrdersController::class,
];
$page = $_GET['admin_page'] ?? 'dashboard';
if (!is_string($page) || !isset($modules[$page])) renderSiteError(404);
// Por ejemplo, admin_page=products selecciona ProductsController. La ruta del
// archivo se construye con el nombre registrado en el mapa de módulos.
$class = $modules[$page];
// Carga la clase elegida en el mapa de módulos. Por ejemplo, ProductsController.php define la clase
// que se instancia debajo.
require_once __DIR__ . '/' . $class . '.php';
(new $class())->index();
