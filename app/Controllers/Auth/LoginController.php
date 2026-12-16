<?php
// Procesa el acceso a la cuenta. La sesión identifica al usuario en las siguientes peticiones y la opción de recordar permite recuperar el acceso más adelante.
use App\Services\LoginAttempts;
use App\Services\Recaptcha;
use App\Services\RememberMe;
/**
 * LoginController.php - Controlador de inicio de sesión
 * 
 * Implementa:
 * - Validación de credenciales con prepared statements (bindParam/bindValue)
 * - session_regenerate_id() para prevenir session fixation
 * - Remember-me (cookie persistente segura con selector:validator)
 * - Protección CSRF básica
 * - Redirección post-login (PRG pattern)
 */

// Procesar TODO antes de cualquier output
// Consultas de usuarios y sesiones recordadas.
require_once __DIR__ . '/../../../model/UserModel.php';

$rememberMe = true;
$loginErrors = [];
$loginEmail = '';
$captchaError = '';
// Consultar la configuración permite saber si está disponible el desafío antes de pedir al usuario
// que lo resuelva.
$captcha = Recaptcha::configured();

if (empty($_SESSION['user_id']) && ($_GET['redirect'] ?? '') === 'shop') {
    $_SESSION['redirect_after_login'] = 'index.php?action=shop';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $field = static fn(string $name): string => is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
    $loginEmail = trim($field('email'));
    $rememberMe = isset($_POST['remember_me']);

    // Un formulario caducado no cuenta como un intento de acceso.
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $field('csrf_token'))) {
        $loginErrors[] = 'La sessió ha caducat. Torna-ho a provar.';
    } else {
        $result = LoginAttempts::authenticate(
            $loginEmail,
            $field('password'),
            trim($field('g-recaptcha-response')),
            [$captcha, 'verify'],
            'verifyUserCredentials'
        );
        if (isset($result['captcha'])) {
            $captchaError = $result['captcha'];
        } elseif (isset($result['error'])) {
            $loginErrors[] = $result['error'];
        } else {
            $user = $result['user'];
            \App\Services\UserSession::start($user);

            // Si marcó "recordarme", crear cookie persistente
            if ($rememberMe) {
                RememberMe::issue((int) $user['id']);
            } else {
                RememberMe::forgetDevice();
            }

            // Tras el POST recuperamos el destino solicitado, salvo en el panel administrativo.
            $defaultRedirect = (($user['rol'] ?? '') === 'admin')
                ? 'index.php?action=admin'
                : 'index.php?action=shop';
            $redirectUrl = $_SESSION['redirect_after_login'] ?? $defaultRedirect;
            unset($_SESSION['redirect_after_login']);

            if (($user['rol'] ?? '') === 'admin') {
                $redirectUrl = 'index.php?action=admin';
            }

            redirect($redirectUrl);
        }
    }
}

// Se recalcula tras procesar el POST para mostrar el reto al tercer fallo.
$loginTries = (int) ($_SESSION['loginTries'] ?? 0);
$requiresCaptcha = LoginAttempts::requiresCaptcha();
$captchaSiteKey = $requiresCaptcha ? $captcha->publicKey() : '';
$captchaTest = $captcha->isTest();
unset($captcha, $result);
\App\Helpers\View::render('login/LoginView', compact(
    'loginErrors', 'loginEmail', 'rememberMe', 'loginTries', 'requiresCaptcha', 'captchaTest', 'captchaError', 'captchaSiteKey'
));
