<?php
// Datos del perfil. Al cambiar el correo, emailUsedByAnotherAccount distingue el correo propio de uno ocupado por otra cuenta.

/**
 * Comprueba si otra cuenta utiliza el correo.
 *
 * @param string $email Correo de la cuenta, por ejemplo ana@example.com.
 * @param int $userId ID de la cuenta.
 * @return bool true si el correo pertenece a otro usuario.
 */
function emailUsedByAnotherAccount(string $email, int $userId): bool
{
    // Al editar el perfil, conservar el correo actual es válido. Por eso la búsqueda de duplicados
    // excluye la propia cuenta.
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id FROM usuaris WHERE email = :email AND id != :id");
    $stmt->bindValue(':email', $email, PDO::PARAM_STR);
    $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
    $stmt->execute();
    return (bool) $stmt->fetch();
}

/**
 * Devuelve los datos de contacto y las preferencias editables. El hash se carga aparte.
 *
 * @param int $userId ID de la cuenta.
 * @return array Datos personales y preferencias del cliente.
 */
function clientProfile(int $userId): array
{
    $stmt = Database::getConnection()->prepare('SELECT nom, email, telefon, diametre_anell, ordre_botiga, joies_pagina FROM usuaris WHERE id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: [];
}

/**
 * Guarda solo el contacto. La talla y el orden del catálogo se conservan al editar el perfil.
 *
 * @param string $nom Nombre del cliente, por ejemplo Ana.
 * @param string $email Correo de la cuenta, por ejemplo ana@example.com.
 * @param int $userId ID de la cuenta.
 * @param string $phone Teléfono de contacto.
 * @return void
 */
function updateClientProfile(string $nom, string $email, int $userId, string $phone): void
{
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('UPDATE usuaris SET nom = ?, email = ?, telefon = ? WHERE id = ?');
    $stmt->execute([$nom, $email, $phone ?: null, $userId]);
}

/**
 * Un diámetro vacío significa que el cliente no ha indicado una talla.
 *
 * @param int $userId ID de la cuenta.
 * @param string $order Criterio de ordenación preferido de la tienda.
 * @param int $quantity Joyas por página, por ejemplo 6.
 * @param string $diameter Diámetro preferido del anillo.
 * @return void
 */
function saveShoppingPreferences(int $userId, string $order, int $quantity, string $diameter): void
{
    $stmt = Database::getConnection()->prepare('UPDATE usuaris SET ordre_botiga=?, joies_pagina=?, diametre_anell=? WHERE id=?');
    $stmt->execute([$order, $quantity, $diameter ?: null, $userId]);
}

/**
 * Consulta la contraseña almacenada para comprobar la actual.
 *
 * @param int $userId ID de la cuenta.
 * @return string Hash de la contraseña.
 */
function clientPasswordHash(int $userId): string
{
    $pdo = Database::getConnection();
    $stmtPwd = $pdo->prepare('SELECT password FROM usuaris WHERE id = :id');
    $stmtPwd->bindValue(':id', $userId, PDO::PARAM_INT);
    $stmtPwd->execute();
    $currentHash = $stmtPwd->fetchColumn();
    return (string) $currentHash;
}

/**
 * El enlace de recuperación y el hash previo son dos vías de autorización distintas. La escritura y la revocación se confirman juntas.
 *
 * @param string $newHash Hash de la nueva contraseña.
 * @param int $userId ID de la cuenta.
 * @param string|null $resetHash Hash del token de recuperación, si procede.
 * @param string|null $expectedHash Hash anterior esperado para evitar sobrescribir un cambio posterior.
 * @return bool true si se pudo actualizar.
 */
function updateClientPassword(string $newHash, int $userId, ?string $resetHash = null, ?string $expectedHash = null): bool
{
    $pdo = Database::getConnection();
    if (!$pdo) return false;

    // La contraseña y los recordatorios deben cambiar juntos, incluso si falla un borrado.
    $pdo->beginTransaction();
    try {
        // Bloqueamos primero la cuenta, igual que al solicitar el correo.
        if ($resetHash !== null) {
            $lock = $pdo->prepare('SELECT id FROM usuaris WHERE id = ? FOR UPDATE');
            $lock->execute([$userId]);
            $lock->closeCursor();
            // El enlace pudo caducar o usarse en otra pestaña. Solo continuamos si este DELETE elimina exactamente una fila.
            $consume = $pdo->prepare('DELETE FROM password_resets WHERE user_id = ? AND token_hash = ? AND expires > ?');
            $consume->execute([$userId, $resetHash, time()]);
            // rowCount cuenta las filas borradas. Si otra petición ya consumió el enlace, devuelve cero.
            if ($consume->rowCount() !== 1) {
                $pdo->rollBack();
                return false;
            }
        }
        $sql = 'UPDATE usuaris SET password = :pass WHERE id = :id';
        $params = [':pass' => $newHash, ':id' => $userId];
        // Evita sobrescribir un cambio realizado entre la comprobación y el guardado.
        if ($expectedHash !== null) {
            $sql .= ' AND password = :previous';
            $params[':previous'] = $expectedHash;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :id')->execute([':id' => $userId]);
        $pdo->prepare('DELETE FROM password_resets WHERE user_id = :id')->execute([':id' => $userId]);
        // El cambio de contraseña y la retirada de los enlaces y accesos recordados se confirman a la vez.
        return $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/**
 * Elimina la cuenta del cliente identificado.
 *
 * @param int $userId ID de la cuenta.
 * @return void
 */
function deleteClientAccount(int $userId): void
{
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("DELETE FROM usuaris WHERE id = :id");
    $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
    $stmt->execute();
}
