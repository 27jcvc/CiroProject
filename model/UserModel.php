<?php
// Operaciones de base de datos de las cuentas. Los controladores deciden qué operación solicitar y cómo responder al usuario.
/**
 * UserModel.php - Modelo de usuarios con prepared statements seguros
 * 
 * Proporciona funciones para autenticación, registro, gestión de sesiones
 * y funcionalidad "Recordar-me" (remember-me) usando tokens persistentes.
 * 
 * Todas las consultas usan bindParam() o bindValue() explícitamente
 * para evitar inyección SQL.
 * 
 * @package ProjectCiro\Model
 * @author Ciro Team
 * @version 1.0
 */

// Conexión PDO compartida por los modelos.
require_once __DIR__ . '/../config/Database.php';

/**
 * Verifica las credenciales de un usuario (email + password)
 * @throws PDOException Si hay error de base de datos
 *
 * @param string $email Correo de la cuenta, por ejemplo ana@example.com.
 * @param string $password Contraseña introducida en el formulario.
 * @return array|false Usuario autenticado o false si falla.
 */
function verifyUserCredentials(string $email, string $password): array|false
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    // Consulta preparada con placeholder nombrado
    $stmt = $connexio->prepare(
        'SELECT id, nom, email, password, rol FROM usuaris WHERE email = :email'
    );

    // bindValue: vincula el VALOR actual de $email (evaluación inmediata)
    $stmt->bindValue(':email', $email, PDO::PARAM_STR);

    // Ejecutar consulta
    $stmt->execute();

    // Obtener usuario (fetch devuelve false si no hay resultados)
    $user = $stmt->fetch();

    Database::close($connexio);

    // Verificar password con password_verify()
    // El hash guardado contiene el algoritmo y la sal. Generar otro hash con una sal nueva impediría
    // compararlos directamente.
    if ($user && password_verify($password, $user['password'])) {
        // No devolver el hash de la contraseña
        unset($user['password']);
        return $user;
    }

    return false;
}

/**
 * Registra un nuevo usuario
 *
 * @param string $nom Nombre del cliente, por ejemplo Ana.
 * @param string $email Correo de la cuenta, por ejemplo ana@example.com.
 * @param string $password Contraseña introducida en el formulario.
 * @param string $rol Rol de la cuenta, por ejemplo user.
 * @return int|false ID generado o false si falla.
 */
function registerUser(string $nom, string $email, string $password, string $rol = 'user'): int|false
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    // Hashear contraseña antes de guardar
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Consulta preparada para INSERT
    $stmt = $connexio->prepare(
        'INSERT INTO usuaris (nom, email, password, rol) VALUES (:nom, :email, :password, :rol)'
    );

    // bindParam para cada parámetro
    $stmt->bindParam(':nom', $nom, PDO::PARAM_STR);
    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
    $stmt->bindParam(':password', $passwordHash, PDO::PARAM_STR);
    $stmt->bindParam(':rol', $rol, PDO::PARAM_STR);

    $result = $stmt->execute();

    $lastId = $result ? (int) $connexio->lastInsertId() : false;

    Database::close($connexio);

    return $lastId;
}

/**
 * Verifica si un email ya existe en la base de datos
 *
 * @param string $email Correo de la cuenta, por ejemplo ana@example.com.
 * @return bool true si existe alguna.
 */
function emailExists(string $email): bool
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    $stmt = $connexio->prepare(
        'SELECT 1 FROM usuaris WHERE email = :email LIMIT 1'
    );

    $stmt->bindValue(':email', $email, PDO::PARAM_STR);
    $stmt->execute();

    $exists = $stmt->fetchColumn() !== false;

    Database::close($connexio);

    return $exists;
}

/**
 * Obtiene usuario por ID (para remember-me / sesión)
 *
 * @param int $userId ID de la cuenta.
 * @return array|false Datos del usuario o false si falta.
 */
function getUserById(int $userId): array|false
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    // La sesión y la API solo necesitan los datos básicos. El perfil ampliado se lee en AccountModel.
    $stmt = $connexio->prepare(
        'SELECT id, nom, email, rol, created_at FROM usuaris WHERE id = :id'
    );

    $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    $user = $stmt->fetch();

    Database::close($connexio);

    return $user !== false ? $user : false;
}

/**
 * Guarda/actualiza token de remember-me para un usuario
 *
 * @param int $userId ID de la cuenta.
 * @param string $selector Parte de la credencial que identifica el registro.
 * @param string $validatorHash Hash del valor que se compara al restaurar la sesión.
 * @param int $expires Fecha de caducidad en segundos Unix.
 * @return bool true si se guardaron.
 */
function saveRememberToken(int $userId, string $selector, string $validatorHash, int $expires): bool
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    // INSERT ... ON DUPLICATE KEY UPDATE (requiere UNIQUE KEY en selector)
    $stmt = $connexio->prepare(
        'INSERT INTO remember_tokens (selector, user_id, validator_hash, expires) 
         VALUES (:selector, :user_id, :validator_hash, :expires)
         ON DUPLICATE KEY UPDATE validator_hash = :validator_hash2, expires = :expires2'
    );

    $stmt->bindParam(':selector', $selector, PDO::PARAM_STR);
    $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindParam(':validator_hash', $validatorHash, PDO::PARAM_STR);
    $stmt->bindParam(':expires', $expires, PDO::PARAM_INT);
    // Para ON DUPLICATE KEY necesitamos repetir los parámetros
    $stmt->bindParam(':validator_hash2', $validatorHash, PDO::PARAM_STR);
    $stmt->bindParam(':expires2', $expires, PDO::PARAM_INT);

    $result = $stmt->execute();

    Database::close($connexio);

    return $result;
}

/**
 * Busca token remember-me por selector
 *
 * @param string $selector Parte de la credencial que identifica el registro.
 * @return array|false Registro o false si no se encuentra.
 */
function findRememberToken(string $selector): array|false
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    $stmt = $connexio->prepare(
        // La consulta descarta las credenciales caducadas aunque sigan en la tabla.
        // RememberMe::restore compara después el hash del validador con el de la cookie.
        'SELECT selector, user_id, validator_hash, expires 
         FROM remember_tokens 
         WHERE selector = :selector AND expires > :now'
    );

    $now = time();
    $stmt->bindParam(':selector', $selector, PDO::PARAM_STR);
    $stmt->bindParam(':now', $now, PDO::PARAM_INT);

    $stmt->execute();

    $token = $stmt->fetch();

    Database::close($connexio);

    return $token !== false ? $token : false;
}

/**
 * Elimina token remember-me (logout)
 *
 * @param string $selector Parte de la credencial que identifica el registro.
 * @return bool true si se ejecutó el borrado.
 */
function deleteRememberToken(string $selector): bool
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    $stmt = $connexio->prepare(
        'DELETE FROM remember_tokens WHERE selector = :selector'
    );

    $stmt->bindValue(':selector', $selector, PDO::PARAM_STR);
    $result = $stmt->execute();

    Database::close($connexio);

    return $result;
}

/**
 * Limpia tokens remember-me expirados
 * 
 * @return int Número de tokens eliminados
 */
// Los tokens de «Recordarme» permiten recuperar el acceso en visitas posteriores.
// Esta limpieza se ocupa de los que ya han caducado, sin borrar cuentas de usuario.
/**
 * Elimina las credenciales persistentes caducadas.
 *
 * @return int Número de registros eliminados.
 */
function cleanupExpiredRememberTokens(): int
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return 0;
    }

    $stmt = $connexio->prepare(
        'DELETE FROM remember_tokens WHERE expires < :now'
    );

    $now = time();
    $stmt->bindParam(':now', $now, PDO::PARAM_INT);
    $stmt->execute();

    $count = $stmt->rowCount();

    Database::close($connexio);

    return $count;
}

/**
 * Crea token de recuperación de contraseña
 *
 * @param string $email Correo de la cuenta, por ejemplo ana@example.com.
 * @return string|false Token de recuperación o false si falla.
 */
function createPasswordResetToken(string $email): string|false
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    // Serializa solicitudes de la misma cuenta y evita invalidar el correo por un doble clic.
    $connexio->beginTransaction();
    try {
        $stmt = $connexio->prepare('SELECT id FROM usuaris WHERE email = ? FOR UPDATE');
        $stmt->execute([$email]);
        // Solo necesitamos el ID. fetchColumn devuelve ese valor directamente y false si no hay fila.
        $id = $stmt->fetchColumn();
        if (!$id) {
            $connexio->rollBack();
            return false;
        }
        $stmt = $connexio->prepare('SELECT 1 FROM password_resets WHERE user_id = ? AND expires > ?');
        // El enlace dura 3600 segundos. Si quedan más de 3540, se pidió hace menos de un minuto
        // y conservamos el enlace anterior para que el primer correo siga siendo útil.
        $stmt->execute([$id, time() + 3540]);
        if ($stmt->fetchColumn()) {
            $connexio->rollBack();
            return false;
        }
        // random_bytes genera 32 bytes impredecibles. bin2hex los convierte en los 64 caracteres
        // hexadecimales que admite el controlador en la URL.
        $token = bin2hex(random_bytes(32));
        $connexio->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$id]);
        $stmt = $connexio->prepare('INSERT INTO password_resets (token_hash, user_id, expires) VALUES (?, ?, ?)');
        // Guardamos el resumen SHA-256 para poder buscar el token sin almacenar el enlace en claro.
        $stmt->execute([hash('sha256', $token), $id, time() + 3600]);
        $connexio->commit();
        return $token;
    } catch (Throwable $e) {
        if ($connexio->inTransaction()) $connexio->rollBack();
        throw $e;
    }
}

/**
 * Invalida el enlace de recuperación.
 *
 * @param string $token Token que se debe comprobar.
 * @return void
 */
function deletePasswordResetToken(string $token): void
{
    Database::getConnection()->prepare('DELETE FROM password_resets WHERE token_hash = ?')
        ->execute([hash('sha256', $token)]);
}

/**
 * Verifica token de recuperación de contraseña
 *
 * @param string $token Token que se debe comprobar.
 * @return array|false Datos asociados o false si no es válido.
 */
function verifyPasswordResetToken(string $token): array|false
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    $tokenHash = hash('sha256', $token);
    $now = time();

    // La comprobación definitiva se repite al consumir el enlace en la transacción.
    $stmt = $connexio->prepare(
        'SELECT u.id
         FROM usuaris u
         INNER JOIN password_resets pr ON pr.user_id = u.id
         WHERE pr.token_hash = :token AND pr.expires > :now'
    );
    $stmt->bindParam(':token', $tokenHash, PDO::PARAM_STR);
    $stmt->bindParam(':now', $now, PDO::PARAM_INT);
    $stmt->execute();

    $user = $stmt->fetch();

    Database::close($connexio);

    return $user !== false ? $user : false;
}

/**
 * Actualiza contraseña y limpia token de recuperación
 *
 * @param int $userId ID de la cuenta.
 * @param string $newPassword Nueva contraseña antes de calcular el hash.
 * @param string $token Token que se debe comprobar.
 * @return bool true si se completó el cambio.
 */
function resetUserPassword(int $userId, string $newPassword, string $token): bool
{
    // Datos del perfil del cliente.
    require_once __DIR__ . '/AccountModel.php';
    // AccountModel recibe el hash de la nueva contraseña y el SHA-256 que identifica el enlace en password_resets.
    // Para la contraseña usamos password_hash porque añade una sal aleatoria y aplica un algoritmo
    // costoso que dificulta probar muchas contraseñas. PASSWORD_DEFAULT deja la elección a PHP.
    return updateClientPassword(password_hash($newPassword, PASSWORD_DEFAULT), $userId, hash('sha256', $token));
}
