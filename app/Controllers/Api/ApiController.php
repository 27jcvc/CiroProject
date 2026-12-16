<?php
// Entrada de la API REST. Distingue las operaciones sobre artículos de las relacionadas con autenticación.
/**
 * ApiController.php - Controlador API REST
 *
 * @package ProjectCiro\Controllers\Api
 */

// Carga las utilidades que emplea la API para trabajar con tokens JWT. require_once evita repetir la
// carga.
require_once __DIR__ . '/../../../lib/JwtHandler.php';

/**
 * La API admite cualquier valor JSON. Si el cuerpo está vacío, es inválido o contiene null, se usa un array vacío.
 *
 * @return mixed Datos JSON o una lista vacía si faltan o no se pueden decodificar.
 */
function apiRequestBody(): mixed
{
    // PHP deja el JSON fuera de $_POST. php://input permite leer el cuerpo y el segundo argumento
    // convierte los objetos en arrays asociativos.
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

/**
 * Responde con el error 405 de la API si el método no es POST.
 *
 * @return void Permite continuar únicamente con una petición POST.
 */
function requireApiPost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') apiError('Mètode no permès', 405);
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Devuelve los datos de la API en formato JSON.
 *
 * @param mixed $data Datos de la respuesta, por ejemplo ['id' => 12].
 * @param string $message Mensaje que se comunica al recibir la respuesta.
 * @param int $code Código HTTP, por ejemplo 400 para una petición incorrecta.
 * @return never Termina la respuesta HTTP.
 */
function apiSuccess(mixed $data = null, string $message = '', int $code = 200): never {
    http_response_code($code);
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => $data,
        'timestamp' => time()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Envía el error de la API con su código HTTP.
 *
 * @param string $message Mensaje que se comunica al recibir la respuesta.
 * @param int $code Código HTTP, por ejemplo 400 para una petición incorrecta.
 * @param mixed $errors Detalles del fallo, por ejemplo los campos inválidos.
 * @return never Termina la respuesta HTTP.
 */
function apiError(string $message, int $code = 400, mixed $errors = null): never {
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'message' => $message,
        'errors' => $errors,
        'timestamp' => time()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Extrae la identidad del token de la petición.
 *
 * @return array|null Contenido validado o null.
 */
function getJwtPayload(): ?array {
    // Apache puede cambiar el nombre de la cabecera de autorización al reescribir la ruta.
    // Tras una reescritura de Apache, la cabecera puede aparecer con el prefijo
    // REDIRECT_. Por eso se consultan ambos nombres.
    $authHeader = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if ($authHeader === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers() ?: [];
        foreach ($headers as $name => $value) {
            // Los nombres de las cabeceras HTTP admiten distintas combinaciones de mayúsculas.
            // strcasecmp compara el nombre sin modificar el contenido del token.
            if (strcasecmp((string) $name, 'Authorization') === 0) {
                $authHeader = (string) $value;
                break;
            }
        }
    }

    if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
        return null;
    }
    // El primer grupo contiene solo el JWT. Bearer identifica el esquema de acceso
    // y queda fuera de los datos que se verifican.
    return JwtHandler::validate($matches[1]);
}

/**
 * Exige autenticación y detiene la petición si falla.
 *
 * @return array Datos de la identidad autenticada.
 */
function requireAuth(): array {
    $payload = getJwtPayload();
    if (!$payload || !isset($payload['user_id'])) {
        apiError('Accés no autoritzat: el token no és vàlid o ha caducat', 401);
    }
    return $payload;
}

/**
 * Comprueba que el usuario puede acceder a administración.
 *
 * @return array Datos de la identidad autorizada.
 */
function requireAdmin(): array {
    $payload = requireAuth();
    if (($payload['rol'] ?? '') !== 'admin') {
        apiError('Accés denegat: calen permisos d’administració', 403);
    }
    return $payload;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// Calculamos el prefijo según la carpeta de instalación para que la API también funcione en subdirectorios.
$path = preg_replace('~^.*?/api(?=/|$)~', '', $path) ?? $path;
$path = rtrim($path, '/');

try {
    if ($path === '/articles' || str_starts_with($path, '/articles/')) {
        // Delega las operaciones de artículos de la API REST en su controlador específico.
        require __DIR__ . '/RestArticlesController.php';
    } elseif (str_starts_with($path, '/auth/')) {
        // Delega las peticiones de autenticación de la API en su controlador específico.
        require __DIR__ . '/RestAuthController.php';
    } elseif ($path === '/health') {
        apiSuccess([
            'status' => 'ok',
            'version' => '1.0.0',
            'timestamp' => time()
        ]);

    } else {
        apiError('Ruta no trobada', 404);
    }
} catch (Throwable $e) {
    error_log("API Error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    apiError('Error intern del servidor', 500);
}
