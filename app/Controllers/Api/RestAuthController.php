<?php
// Autenticación para consumidores de la API REST. La pantalla de acceso de la tienda sigue otro recorrido por Auth/LoginController.php.
// Respuestas JSON para /auth. La web utiliza los controladores de Auth y sesiones PHP.
// Consultas de usuarios y sesiones recordadas.
require_once __DIR__ . '/../../../model/UserModel.php';

// AUTH
if ($path === '/auth/login') {
    // Comprobar el método antes de leer el cuerpo impide tratar una visita por GET como un intento de
    // acceso.
    requireApiPost();

    $input = apiRequestBody();
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';
    // El cliente debe enviar un booleano JSON. Al convertir a bool, PHP considera
    // verdadera incluso la cadena "false" porque contiene texto.
    $remember = (bool)($input['remember_me'] ?? false);

    if (!$email || !$password) {
        apiError('Cal indicar el correu electrònic i la contrasenya', 400);
    }

    $user = verifyUserCredentials($email, $password);
    if (!$user) {
        apiError('Credencials incorrectes', 401);
    }

    $token = JwtHandler::generate([
        'user_id' => $user['id'],
        'email' => $user['email'],
        'rol' => $user['rol'],
        'nom' => $user['nom'] ?? ''
    ], $remember ? (30 * 24 * 60 * 60) : (24 * 60 * 60));

    $response = ['token' => $token, 'user' => $user];
    // Además de ampliar la duración del JWT, la API entrega otra credencial en el JSON.
    // La web gestiona su propia cookie en RememberMe::issue.
    if ($remember) {
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
        $validatorHash = hash('sha256', $validator);
        $expires = time() + (30 * 24 * 60 * 60);
        saveRememberToken($user['id'], $selector, $validatorHash, $expires);
        $response['remember_token'] = $selector . ':' . $validator;
    }

    apiSuccess($response, 'Sessió iniciada correctament');

} elseif ($path === '/auth/register') {
    requireApiPost();

    $input = apiRequestBody();
    $nom = trim($input['nom'] ?? '');
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $confirm = $input['confirm_password'] ?? '';

    $errors = [];
    if (strlen($nom) < 2) $errors[] = 'El nom ha de tenir almenys 2 caràcters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Correu electrònic no vàlid.';
    if (strlen($password) < 8) $errors[] = 'La contrasenya ha de tenir almenys 8 caràcters.';
    if ($password !== $confirm) $errors[] = 'Les contrasenyes no coincideixen.';
    if (emailExists($email)) $errors[] = 'Aquest correu electrònic ja està registrat.';

    if (!empty($errors)) {
        apiError('Errors de validació', 422, $errors);
    }

    $userId = registerUser($nom, $email, $password);
    if (!$userId) {
        apiError('Error en registrar usuari', 500);
    }

    $user = getUserById($userId);
    $token = JwtHandler::generate([
        'user_id' => $user['id'],
        'email' => $user['email'],
        'rol' => $user['rol'],
        'nom' => $user['nom']
    ]);

    apiSuccess(['token' => $token, 'user' => $user], 'Registre exitós', 201);

} elseif ($path === '/auth/me') {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') apiError('Mètode no permès', 405);

    $payload = requireAuth();
    // Consultar la cuenta permite devolver los datos actuales del perfil aunque hayan
    // cambiado desde la emisión del JWT.
    $user = getUserById((int)$payload['user_id']);
    if (!$user) apiError('Usuari no trobat', 404);

    apiSuccess($user);

} elseif ($path === '/auth/logout') {
    requireApiPost();

    // Esta ruta confirma la salida sin revocar el JWT. El cliente debe descartar su copia.
    // Una copia conservada sigue siendo válida hasta que caduque.
    apiSuccess(null, 'Sessió tancada correctament');

} elseif ($path === '/auth/refresh') {
    requireApiPost();

    $payload = getJwtPayload();
    if (!$payload) apiError('Token invàlid', 401);

    // A diferencia de /auth/me, esta ruta reutiliza el perfil y el rol del JWT anterior.
    // Al omitir el segundo argumento, generate aplica la duración predeterminada de un día.
    $newToken = JwtHandler::generate([
        'user_id' => $payload['user_id'],
        'email' => $payload['email'],
        'rol' => $payload['rol'],
        'nom' => $payload['nom'] ?? ''
    ]);

    apiSuccess(['token' => $newToken], 'Token renovat');

} elseif ($path === '/auth/forgot-password') {
    requireApiPost();

    $input = apiRequestBody();
    $email = trim($input['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        apiError('Correu electrònic no vàlid', 400);
    }

    if (!\App\Services\PasswordRecovery::request($email)) {
        apiError('Servei de correu no disponible', 503);
    }

    apiSuccess(null, 'Si el correu està registrat, rebràs les instruccions');

} elseif ($path === '/auth/reset-password') {
    requireApiPost();

    $input = apiRequestBody();
    $token = $input['token'] ?? '';
    $password = $input['password'] ?? '';
    $confirm = $input['confirm_password'] ?? '';

    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token) || !is_string($password) || !$password) {
        apiError('Token i nova contrasenya requerits', 400);
    }

    if (strlen($password) < 8) {
        apiError('La contrasenya ha de tenir almenys 8 caràcters', 400);
    }

    if ($password !== $confirm) {
        apiError('Les contrasenyes no coincideixen', 400);
    }

    $user = verifyPasswordResetToken($token);
    if (!$user) {
        apiError('Token invàlid o expirat', 400);
    }

    // El enlace puede caducar entre la consulta y el guardado. Solo el modelo confirma
    // que pudo consumirlo y cambiar la contraseña en la misma transacción.
    if (resetUserPassword((int)$user['id'], $password, $token)) {
        apiSuccess(null, 'Contrasenya actualitzada correctament');
    }

    apiError('Enllaç invàlid o caducat', 400);
}

apiError('Ruta no trobada', 404);
