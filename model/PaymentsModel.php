<?php
// Métodos de pago guardados por el cliente. Listar, editar o eliminar estos registros forma parte del mantenimiento de la cuenta.

/**
 * Consulta los métodos de pago del cliente.
 *
 * @param int $userId ID de la cuenta.
 * @return array Lista de métodos guardados.
 */
function listClientPayments(int $userId): array
{
    $pdo = Database::getConnection();
    $paymentMethods = [];

    if ($pdo) {
        // Si todavía no existe la tabla de pagos, la vista puede seguir mostrando el estado vacío.
        $hasPayments = Database::hasTable($pdo, 'metodes_pagament');

        if ($hasPayments) {
            $stmt = $pdo->prepare("SELECT * FROM metodes_pagament WHERE usuari_id = :uid ORDER BY es_principal DESC, created_at DESC");
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $paymentMethods = $stmt->fetchAll();
        }
    }
    return $paymentMethods;
}

/**
 * Retira un método de pago de la cuenta.
 *
 * @param int $userId ID de la cuenta.
 * @param int $id Identificador del registro.
 * @return void
 */
function deleteClientPayment(int $userId, int $id): void
{
    $pdo = Database::getConnection();
    if (!$pdo) return;
    $pdo->prepare("DELETE FROM metodes_pagament WHERE id = :id AND usuari_id = :uid")->execute([':id' => $id, ':uid' => $userId]);
}

/**
 * El controlador ya ha enmascarado el número antes de llegar al modelo.
 *
 * @param int $userId ID de la cuenta.
 * @param int|null $id ID del método o null para crear uno.
 * @param array $values En orden, tipo, titular, número enmascarado, caducidad y marca de principal.
 * @return void
 */
function saveClientPayment(int $userId, ?int $id, array $values): void
{
    $pdo = Database::getConnection();
    if (!$pdo) return;
    [$tipus, $titular, $numeroMasked, $expiracio, $es_principal] = $values;
    if ($id === null) {
        if ($es_principal) {
            $pdo->prepare("UPDATE metodes_pagament SET es_principal = 0 WHERE usuari_id = :uid")->execute([':uid' => $userId]);
        }
        $stmt = $pdo->prepare("INSERT INTO metodes_pagament (usuari_id, tipus, titular, numero_masked, expiracio, es_principal) VALUES (:uid, :tipus, :titular, :numero, :exp, :principal)");
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':tipus', $tipus, PDO::PARAM_STR);
        $stmt->bindValue(':titular', $titular, PDO::PARAM_STR);
        $stmt->bindValue(':numero', $numeroMasked, PDO::PARAM_STR);
        $stmt->bindValue(':exp', $expiracio, PDO::PARAM_STR);
        $stmt->bindValue(':principal', $es_principal, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        if ($es_principal) {
            $pdo->prepare("UPDATE metodes_pagament SET es_principal = 0 WHERE usuari_id = :uid AND id != :id")->execute([':uid' => $userId, ':id' => $id]);
        }
        $stmt = $pdo->prepare("UPDATE metodes_pagament SET tipus = :tipus, titular = :titular, numero_masked = :numero, expiracio = :exp, es_principal = :principal WHERE id = :id AND usuari_id = :uid");
        $stmt->bindValue(':tipus', $tipus, PDO::PARAM_STR);
        $stmt->bindValue(':titular', $titular, PDO::PARAM_STR);
        $stmt->bindValue(':numero', $numeroMasked, PDO::PARAM_STR);
        $stmt->bindValue(':exp', $expiracio, PDO::PARAM_STR);
        $stmt->bindValue(':principal', $es_principal, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
