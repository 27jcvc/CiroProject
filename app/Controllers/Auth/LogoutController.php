<?php
// Cierra el acceso de la cuenta actual. El cierre de sesión y la eliminación de la cuenta son operaciones distintas.
/**
 * LogoutController.php - Cierre de sesión seguro
 * 
 * Implementa:
 * - session_destroy() para borrar datos del servidor
 * - Eliminación de cookie de sesión del cliente
 * - Eliminación de cookie remember-me (si existe)
 * - Limpieza de token remember-me en BD
 */

// Consultas de usuarios y sesiones recordadas.
require_once __DIR__ . '/../../../model/UserModel.php';

\App\Services\RememberMe::forgetDevice();

// 3. Obtener y borrar cookie de sesión actual
$sessionName = session_name(); // Normalmente 'PHPSESSID'
// El navegador identifica la cookie por nombre, ruta y dominio. Hay que reutilizar esos datos al
// caducarla.
$sessionCookieParams = session_get_cookie_params();

// 4. Destruir datos de sesión en el servidor
// session_unset() limpia $_SESSION, session_destroy() borra el archivo de sesión
$_SESSION = [];           // Limpiar array superglobal
session_unset();          // Liberar variables de sessió
session_destroy();        // Destruir sessió en almacenamiento

// 5. Eliminar cookie de sesión del navegador
setcookie($sessionName, '', [
    'expires' => time() - 3600,
    'path' => $sessionCookieParams['path'] ?? '/',
    'domain' => $sessionCookieParams['domain'] ?? '',
    'secure' => $sessionCookieParams['secure'] ?? true,
    'httponly' => $sessionCookieParams['httponly'] ?? true,
    'samesite' => $sessionCookieParams['samesite'] ?? 'Lax',
]);

// 6. Redirigir a home
redirect('index.php?action=home');
