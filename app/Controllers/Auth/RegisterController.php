<?php
// Procesa el alta de una cuenta. El formulario recoge los datos y el modelo se encarga de guardarlos.
/**
 * RegisterController.php - Controlador de registro de usuarios
 * 
 * Implementa:
 * - Validación de datos de entrada
 * - Prepared statements con bindParam para INSERT
 * - Verificación de email único
 * - Hash de contraseña con password_hash()
 * - Auto-login tras registro (opcional)
 * - Redirección post-registro (PRG pattern)
 */

// Procesar TODO antes de cualquier output
// Consultas de usuarios y sesiones recordadas.
require_once __DIR__ . '/../../../model/UserModel.php';

// Si s'arriba des del modal de preferits, tornar a la botiga després del registre.
if (($_GET['redirect'] ?? '') === 'shop') {
    // Guardar el destino en sesión permite volver a la tienda después de enviar el formulario aunque
    // se pierda la consulta inicial.
    $_SESSION['redirect_after_register'] = 'index.php?action=shop';
}

// PROCESAR FORMULARIO REGISTRO (POST)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Validamos el formulario antes de crear la cuenta.
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $registerErrors = ['La sessió ha caducat. Torna-ho a provar.'];
        $registerData = ['nom' => '', 'email' => ''];
    } else {
    $nom = trim($_POST["nom"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';
    $confirmPassword = $_POST["confirm_password"] ?? '';
    
    $errors = \App\Services\AccountRules::registration($nom, $email, $password, $confirmPassword);
    
    if (!empty($errors)) {
        $registerErrors = $errors;
        $registerData = [
            'nom' => htmlspecialchars($nom),
            'email' => htmlspecialchars($email),
        ];
    } else {
        // REGISTRAR USUARIO (usa prepared statements con bindParam)
        $userId = registerUser($nom, $email, $password, 'user');
        
        if ($userId === false) {
            $registerErrors = ["Error en registrar l'usuari. Torneu a provar."];
            $registerData = [
                'nom' => htmlspecialchars($nom),
                'email' => htmlspecialchars($email),
            ];
        } else {
            \App\Services\UserSession::start(['id' => $userId, 'nom' => $nom, 'email' => $email]);
            \App\Services\RememberMe::issue($userId);

            $redirectUrl = $_SESSION['redirect_after_register'] ?? 'index.php?action=shop';
            unset($_SESSION['redirect_after_register']);

            redirect($redirectUrl);
        }
    }
    }
}

// MOSTRAR FORMULARIO REGISTRO (GET)
$registerErrors = $registerErrors ?? [];
$registerData = $registerData ?? ['nom' => '', 'email' => ''];

\App\Helpers\View::render('register/RegisterView', compact(
    'registerErrors', 'registerData'
));
