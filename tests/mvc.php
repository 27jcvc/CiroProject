<?php
// Ejecutar con php tests/mvc.php. No requiere servidor web ni modifica cuentas.
if (PHP_SAPI !== 'cli') exit;
$root = dirname(__DIR__);
require_once $root . '/app/Helpers/FunctionsHelper.php';
// Carga el ayudante que convierte una plantilla PHP y sus datos en HTML.
require_once $root . '/app/Helpers/View.php';
// Carga el ayudante de formato para comprobar la presentación de los datos.
require_once $root . '/app/Helpers/Format.php';
// Carga las reglas de la cesta para probar el cálculo de cantidades e importes.
require_once $root . '/app/Services/Cart.php';
// Carga las reglas de acceso para comprobar cuándo se requiere el desafío adicional.
require_once $root . '/app/Services/LoginAttempts.php';
// Lee las opciones de ordenación que comparten el catálogo y las preferencias de la cuenta.
require_once $root . '/config/shop_orders.php';

use App\Helpers\View;
use App\Services\Cart;
use App\Services\LoginAttempts;

/**
 * Comprueba una condición de la prueba e informa del resultado.
 *
 * @param bool $ok true si la comprobación se cumple.
 * @param string $message Descripción de la condición comprobada.
 * @return void
 * @throws \RuntimeException Si no se cumple la condición.
 */
function check(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

// Convertir avisos en excepciones hace fallar la prueba si una vista usa una variable ausente
// aunque llegue a generar HTML.
set_error_handler(static function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});

// El archivo devuelve el mapa de acciones y alias. La asignación guarda ese array en $routes.
$routes = require $root . '/config/routes.php';
foreach ($routes['actions'] as $name => $controller) {
    check(is_file("$root/app/Controllers/$controller.php"), "Falta el controlador de $name");
}
foreach ($routes['aliases'] as $alias => $name) {
    check(isset($routes['actions'][$name]), "Alias sin destino: $alias");
}

// Evita que una vista vuelva a depender de la petición o que se ejecute SQL fuera del modelo.
foreach (['view', 'app/Controllers', 'model'] as $layer) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$layer"));
    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') continue;
        $source = file_get_contents($file->getPathname());
        if ($layer !== 'app/Controllers') {
            foreach (token_get_all($source) as $token) {
                if (is_array($token) && $token[0] === T_VARIABLE) {
                    check(!in_array($token[1], ['$_SESSION','$_GET','$_POST','$_FILES','$_COOKIE','$_SERVER'], true),
                        "Dependencia HTTP en $file, línea {$token[2]}");
                }
            }
        }
        if ($layer !== 'model') {
            check(!preg_match('/Database::getConnection|->(prepare|query)\s*\(/', $source), "Consulta directa en $file");
        }
    }
}

$_SESSION = ['csrf_token' => 'real', 'user_nom' => 'A & B', 'user_id' => 42];
$user = ['nom'=>'<Cliente>', 'email'=>'test@example.invalid', 'telefon'=>'',
    'diametre_anell'=>'17.2', 'ordre_botiga'=>'name-asc', 'joies_pagina'=>12];
// Recoge la lista de diámetros permitidos para que el formulario y la validación usen las mismas
// medidas.
$sizes = require $root . '/config/ring_sizes.php';
$preferences = View::capture('client/ClientPreferences', compact('sizes', 'user'));
check(substr_count($preferences, ' selected') === 3, 'Preferencias sin seleccionar');
foreach (['profile', 'password', 'delete_account'] as $action) {
    $html = View::capture('client/ClientSettings', compact('action', 'user') + ['csrfToken'=>'incorrecto']);
    check(substr_count($html, 'aria-current="page"') === 1, 'Pestaña incorrecta');
    check(str_contains($html, 'value="real"'), 'El formulario debe usar el token de sesión');
    if ($action === 'profile') check(str_contains($html, '&lt;Cliente&gt;'), 'Nombre sin escapar');
}

// Álex Vidal debe producir ÁV. Esta prueba comprueba que la vocal acentuada se conserva.
check(\App\Helpers\Format::initials('Àlex Vidal') === 'ÀV', 'Iniciales con acentos');
check(\App\Helpers\Format::price('1234.5') === '1.234,50 €', 'Precio en euros');
$cart = [1=>2, 2=>['quantity'=>3, 'preu'=>12.50]];
check(Cart::count($cart) === 5 && Cart::total($cart) === 37.5, 'Carrito mixto incorrecto');
$_SESSION['cart'] = $cart;
Cart::setQuantity(1, 0);
check(!isset($_SESSION['cart'][1]), 'No se eliminó la línea');
check(articlePhotoKey('https://images.unsplash.com/foto?w=50') === articlePhotoKey('https://images.unsplash.com/foto?w=90'), 'Foto duplicada');

for ($i=0; $i<3; $i++) {
    LoginAttempts::authenticate('test@example.invalid', 'prueba', '', fn()=>false, fn()=>false);
}
check(LoginAttempts::requiresCaptcha(), 'Falta el reto al tercer fallo');
$result = LoginAttempts::authenticate('test@example.invalid', 'prueba', 'test', fn()=>true, fn()=>['id'=>42]);
check(isset($result['user']) && !LoginAttempts::requiresCaptcha(), 'El contador no se reinició');
echo "MVC, preferencias, cuenta, carrito, fotos y login OK\n";
