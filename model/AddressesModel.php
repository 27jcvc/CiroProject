<?php
// Direcciones del cliente. El ID de cuenta identifica al propietario y el de dirección permite elegir una de sus direcciones para editarla o borrarla.

/**
 * Consulta las direcciones de la cuenta.
 *
 * @param int $userId ID de la cuenta.
 * @return array Lista de direcciones guardadas.
 */
function listClientAddresses(int $userId): array
{
    $pdo = Database::getConnection();
    $addresses = [];

    if ($pdo) {
        // Comprobar la tabla permite devolver la lista inicial vacía en instalaciones que aún no tienen
        // direcciones.
        $hasAddresses = Database::hasTable($pdo, 'adreces');

        if ($hasAddresses) {
            $stmt = $pdo->prepare("SELECT * FROM adreces WHERE usuari_id = :uid ORDER BY es_principal DESC, created_at DESC");
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $addresses = $stmt->fetchAll();
        }
    }
    return $addresses;
}

/**
 * Borra la dirección solo si pertenece al cliente.
 *
 * @param int $userId ID de la cuenta.
 * @param int $addressId ID de la dirección.
 * @return void
 */
function deleteClientAddress(int $userId, int $addressId): void
{
    $pdo = Database::getConnection();
    if (!$pdo) return;
    $pdo->prepare("DELETE FROM adreces WHERE id = :id AND usuari_id = :uid")->execute([':id' => $addressId, ':uid' => $userId]);
}

/**
 * Un ID nulo crea una dirección. Al editar se exige también el ID del propietario.
 *
 * @param int $userId ID de la cuenta.
 * @param int|null $addressId ID de la dirección o null para crearla.
 * @param array $values En orden, nombre, apellidos, dirección, ciudad, código postal, provincia, país, teléfono y marca de principal.
 * @return void
 */
function saveClientAddress(int $userId, ?int $addressId, array $values): void
{
    $pdo = Database::getConnection();
    if (!$pdo) return;
    [$nom, $cognoms, $adreca, $ciutat, $codi_postal, $provincia, $pais, $telefon, $es_principal] = $values;
    if ($addressId === null) {
        $stmt = $pdo->prepare("INSERT INTO adreces (usuari_id, nom, cognoms, adreca, ciutat, codi_postal, provincia, pais, telefon, es_principal) VALUES (:uid, :nom, :cognoms, :adreca, :ciutat, :cp, :provincia, :pais, :telefon, :principal)");
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':nom', $nom, PDO::PARAM_STR);
        $stmt->bindValue(':cognoms', $cognoms, PDO::PARAM_STR);
        $stmt->bindValue(':adreca', $adreca, PDO::PARAM_STR);
        $stmt->bindValue(':ciutat', $ciutat, PDO::PARAM_STR);
        $stmt->bindValue(':cp', $codi_postal, PDO::PARAM_STR);
        $stmt->bindValue(':provincia', $provincia, PDO::PARAM_STR);
        $stmt->bindValue(':pais', $pais, PDO::PARAM_STR);
        $stmt->bindValue(':telefon', $telefon, PDO::PARAM_STR);
        $stmt->bindValue(':principal', $es_principal, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        // Si es principal, desmarcar altres
        if ($es_principal) {
            $pdo->prepare("UPDATE adreces SET es_principal = 0 WHERE usuari_id = :uid AND id != :id")->execute([':uid' => $userId, ':id' => $addressId]);
        }
        $stmt = $pdo->prepare("UPDATE adreces SET nom = :nom, cognoms = :cognoms, adreca = :adreca, ciutat = :ciutat, codi_postal = :cp, provincia = :provincia, pais = :pais, telefon = :telefon, es_principal = :principal WHERE id = :id AND usuari_id = :uid");
        $stmt->bindValue(':nom', $nom, PDO::PARAM_STR);
        $stmt->bindValue(':cognoms', $cognoms, PDO::PARAM_STR);
        $stmt->bindValue(':adreca', $adreca, PDO::PARAM_STR);
        $stmt->bindValue(':ciutat', $ciutat, PDO::PARAM_STR);
        $stmt->bindValue(':cp', $codi_postal, PDO::PARAM_STR);
        $stmt->bindValue(':provincia', $provincia, PDO::PARAM_STR);
        $stmt->bindValue(':pais', $pais, PDO::PARAM_STR);
        $stmt->bindValue(':telefon', $telefon, PDO::PARAM_STR);
        $stmt->bindValue(':principal', $es_principal, PDO::PARAM_INT);
        $stmt->bindValue(':id', $addressId, PDO::PARAM_INT);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
