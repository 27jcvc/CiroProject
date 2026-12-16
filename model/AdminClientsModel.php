<?php
// Operaciones del administrador sobre clientes. El listado permite localizar cuentas y deleteClient actúa sobre la cuenta seleccionada.

/**
 * Filtra y pagina los clientes del panel.
 *
 * @param int $page Página solicitada.
 * @param int $perPage Registros por página.
 * @param string $search Texto de búsqueda, vacío para omitir el filtro.
 * @return array{0:array,1:int} Par [clientes de la página, total de coincidencias].
 */
function listAdminClients(int $page, int $perPage, string $search): array
{
    // Excluir el rol admin en la condición común mantiene esas cuentas fuera del listado y de su
    // recuento.
    $where = "WHERE rol <> 'admin'";
    $params = [];
    if ($search !== '') {
        // Cada aparición del término necesita su propio marcador en las consultas preparadas de MySQL.
        $where .= " AND (nom LIKE :search_name OR email LIKE :search_email)";
        $params[':search_name'] = "%{$search}%";
        $params[':search_email'] = "%{$search}%";
    }

    $pdo = Database::getConnection();
    $total = 0;
    $users = [];

    if ($pdo) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuaris {$where}");
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        $total = (int)$stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $pdo->prepare("SELECT id, nom, email, rol, created_at FROM usuaris {$where} ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll();
    }
    return [$users, $total];
}

/**
 * Elimina el cliente seleccionado en administración.
 *
 * @param int|string $id Identificador del registro.
 * @return void
 */
function deleteClient($id): void
{
    $pdo = Database::getConnection();
    if ($pdo) {
        // La condición de rol protege las cuentas administradoras aunque se solicite su eliminación.
        $stmt = $pdo->prepare("DELETE FROM usuaris WHERE id = :id AND rol <> 'admin'");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
