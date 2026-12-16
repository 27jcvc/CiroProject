<?php
// Punto de entrada de la web. Prepara la configuración y las funciones compartidas antes de resolver la petición.
// Para seguir una página concreta, busca su parámetro action en config/routes.php.
/**
 * index.php - Front Controller principal
 * 
 * Configuración segura de sesión, manejo de errores y enrutamiento MVC
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);
// Carga el manejo de errores antes de procesar la ruta solicitada. require_once evita repetir la
// carga.
require_once __DIR__ . '/app/Controllers/ErrorController.php';

// Evitar que una excepción deje media plantilla delante de la página de error.
// Guardar el nivel inicial permite descartar solo los búferes abiertos por la aplicación cuando
// falla una plantilla.
$initialBufferLevel = ob_get_level();
// Retiene la salida de la petición para que PHP pueda enviar cabeceras antes de entregar el
// HTML al navegador.
ob_start();
set_exception_handler(static function (Throwable $e) use ($initialBufferLevel): void {
    error_log((string) $e);
    while (ob_get_level() > $initialBufferLevel && ob_end_clean()) {}
    if (in_array($_GET['action'] ?? '', ['ajax', 'api'], true)) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Error intern del servidor']);
        return;
    }
    renderSiteError(500);
});

// 1. CONFIGURACIÓN SEGURA DE SESIÓN (ANTES DE CUALQUIER OUTPUT)
if (session_status() === PHP_SESSION_NONE) {
    // Opciones de seguridad para la cookie de sesión
    $sessionOptions = [
        'cookie_lifetime' => 0,           // Sesión expira al cerrar navegador
        // La cookie se marca como segura bajo HTTPS. En el entorno local también se admite HTTP.
        'cookie_secure' => (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off'),
        'cookie_httponly' => true,        // Inaccesible desde JavaScript (anti-XSS)
        'cookie_samesite' => 'Lax',       // Protección CSRF (Lax permite enlaces externos)
        'use_strict_mode' => true,        // Rechaza IDs de sesión no inicializados por el servidor
        'sid_length' => 48,               // ID de sesión más largo (más entropía)
        'sid_bits_per_character' => 6,    // Más bits por carácter
    ];
    
    session_start($sessionOptions);
}

// Regenerar ID de sesión periódicamente para prevenir fixation
if (!isset($_SESSION['__regenerated'])) {
    session_regenerate_id(true); // true = borra la sesión antigua
    $_SESSION['__regenerated'] = true;
}

// 2. CARGA AUTOMÁTICA DE CLASES
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/app/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        // El cargador automático calcula $file a partir del nombre de la clase. require_once evita declararla
        // dos veces.
        require_once $file;
    }
});

// Cargar helpers globales
// Deja disponibles las funciones comunes de escape de texto y redirección.
require_once __DIR__ . '/app/Helpers/FunctionsHelper.php';

// 3. CARGAR CONFIGURACIÓN Y BASE DE DATOS
// Conexión PDO compartida por los modelos.
require_once __DIR__ . '/config/Database.php';
Database::inicialize();

// 4. MANEJO DE REMEMBER-ME (COOKIE PERSISTENTE)
if (empty($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    // Consultas de usuarios y sesiones recordadas.
    require_once __DIR__ . '/model/UserModel.php';
    \App\Services\RememberMe::restore($_COOKIE['remember_me']);
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 5. DELEGAR PETICIÓN AL CONTROLADOR FRONTAL
// Con la sesión y la configuración preparadas, entrega la petición al controlador que resuelve la
// ruta.
require_once __DIR__ . '/app/Controllers/MainController.php';
