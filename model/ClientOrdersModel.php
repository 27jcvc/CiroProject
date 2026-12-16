<?php
// Consultas de compras del cliente. Al seguir un pedido, distingue los datos generales de la compra de las líneas correspondientes a cada artículo.

/**
 * Reúne el listado filtrado y los indicadores de cuenta usados por ClientOrders. Los filtros del listado no cambian la identidad de la cuenta.
 *
 * @param int $userId ID de la cuenta.
 * @param int $page Página solicitada.
 * @param int $perPage Registros por página.
 * @param string $search Texto de búsqueda, vacío para omitir el filtro.
 * @param string $statusFilter Estado por el que se filtran los pedidos.
 * @return array Pedidos y datos del resumen del cliente.
 */
function clientOrderSummary(int $userId, int $page, int $perPage, string $search, string $statusFilter): array
{
    $pdo = Database::getConnection();
    $total = 0;
    $orders = [];
    $ordersCount = 0;
    $inProgress = 0;
    $totalSpent = 0.0;
    $ordersThisMonth = 0;
    $spentThisMonth = 0.0;
    $spentPrevMonth = 0.0;
    $primaryAddress = null;
    $primaryPayment = null;

    if ($pdo) {
        try {
            // La comprobación evita consultar una tabla ausente al cargar el historial de una instalación
            // incompleta.
            $hasOrders = Database::hasTable($pdo, 'pedidos');

            if ($hasOrders) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE usuari_id = :uid");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmt->execute();
                $ordersCount = (int) $stmt->fetchColumn();

                $stmt = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE usuari_id = :uid AND estat IN ('pendent','confirmat','enviat')");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmt->execute();
                $inProgress = (int) $stmt->fetchColumn();

                $stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM pedidos WHERE usuari_id = :uid AND estat <> 'cancel·lat'");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmt->execute();
                $totalSpent = (float) $stmt->fetchColumn();

                $stmt = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE usuari_id = :uid AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmt->execute();
                $ordersThisMonth = (int) $stmt->fetchColumn();

                $stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM pedidos WHERE usuari_id = :uid AND estat <> 'cancel·lat' AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmt->execute();
                $spentThisMonth = (float) $stmt->fetchColumn();

                $stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM pedidos WHERE usuari_id = :uid AND estat <> 'cancel·lat' AND created_at >= DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01') AND created_at < DATE_FORMAT(CURDATE(), '%Y-%m-01')");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmt->execute();
                $spentPrevMonth = (float) $stmt->fetchColumn();

                // Filtres reals sobre les comandes (id o títol d'algun article)
                // La búsqueda y el estado filtran la tabla de pedidos. Los indicadores superiores resumen toda la cuenta.
                $where = 'p.usuari_id = :uid';
                $titleLike = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
                $idSearch = preg_replace('/\D+/', '', $search) ?? '';
                $idSearch = ltrim($idSearch, '0');
                if ($idSearch === '') {
                    $idSearch = '0';
                }
                $idLike = '%' . $idSearch . '%';

                if ($search !== '') {
                    $where .= " AND (CAST(p.id AS CHAR) LIKE :qid OR EXISTS (SELECT 1 FROM pedido_items pi WHERE pi.pedido_id = p.id AND pi.titol LIKE :qtitol))";
                }
                if ($statusFilter !== 'all') {
                    $where .= ' AND p.estat = :estat';
                }

                $stmt = $pdo->prepare("SELECT COUNT(*) FROM pedidos p WHERE $where");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                if ($search !== '') {
                    $stmt->bindValue(':qid', $idLike, PDO::PARAM_STR);
                    $stmt->bindValue(':qtitol', $titleLike, PDO::PARAM_STR);
                }
                if ($statusFilter !== 'all') {
                    $stmt->bindValue(':estat', $statusFilter, PDO::PARAM_STR);
                }
                $stmt->execute();
                $total = (int) $stmt->fetchColumn();

                $totalPages = pageCount($total, $perPage);
                $page = min($page, $totalPages);
                $offset = ($page - 1) * $perPage;

                // Calculamos la cantidad de artículos a partir de las líneas de cada pedido.
                $stmt = $pdo->prepare("SELECT p.*,
                        (SELECT COALESCE(SUM(pi.quantitat), 0) FROM pedido_items pi WHERE pi.pedido_id = p.id) AS articles_count,
                        (SELECT pi.titol FROM pedido_items pi WHERE pi.pedido_id = p.id ORDER BY pi.id ASC LIMIT 1) AS first_item,
                        (SELECT a.imatge FROM pedido_items pi LEFT JOIN articles a ON a.id = pi.article_id WHERE pi.pedido_id = p.id ORDER BY pi.id ASC LIMIT 1) AS first_image
                    FROM pedidos p
                    WHERE $where
                    ORDER BY p.created_at DESC
                    LIMIT :limit OFFSET :offset");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                if ($search !== '') {
                    $stmt->bindValue(':qid', $idLike, PDO::PARAM_STR);
                    $stmt->bindValue(':qtitol', $titleLike, PDO::PARAM_STR);
                }
                if ($statusFilter !== 'all') {
                    $stmt->bindValue(':estat', $statusFilter, PDO::PARAM_STR);
                }
                $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $orders = $stmt->fetchAll();
            }

            if (Database::hasTable($pdo, 'adreces')) {
                $stmt = $pdo->prepare("SELECT * FROM adreces WHERE usuari_id = :uid ORDER BY es_principal DESC, created_at DESC LIMIT 1");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmt->execute();
                $primaryAddress = $stmt->fetch() ?: null;
            }

            if (Database::hasTable($pdo, 'metodes_pagament')) {
                $stmt = $pdo->prepare("SELECT * FROM metodes_pagament WHERE usuari_id = :uid ORDER BY es_principal DESC, created_at DESC LIMIT 1");
                $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmt->execute();
                $primaryPayment = $stmt->fetch() ?: null;
            }
        } catch (Throwable $e) {
            error_log('Error client orders: ' . $e->getMessage());
        }
    }
    return compact('total', 'orders', 'ordersCount', 'inProgress', 'totalSpent', 'ordersThisMonth', 'spentThisMonth', 'spentPrevMonth', 'primaryAddress', 'primaryPayment');
}

/**
 * Consulta un pedido del cliente y sus líneas.
 *
 * @param int $userId ID de la cuenta.
 * @param int $orderId ID del pedido.
 * @return array{0:array|false|null,1:array} Par [pedido, artículos].
 */
function clientOrderDetail(int $userId, int $orderId): array
{
    $order = null;
    $items = [];

    if ($orderId > 0) {
        $pdo = Database::getConnection();
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT * FROM pedidos WHERE id = :id AND usuari_id = :uid");
            $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $order = $stmt->fetch();

            if ($order) {
                // Obtenir items de la comanda
                $stmt = $pdo->prepare("SELECT pi.*, a.titol, a.imatge FROM pedido_items pi LEFT JOIN articles a ON pi.article_id = a.id WHERE pi.pedido_id = :pid");
                $stmt->bindValue(':pid', $orderId, PDO::PARAM_INT);
                $stmt->execute();
                $items = $stmt->fetchAll();
                foreach ($items as $index => $item) {
                    $items[$index]['lineTotal'] = ($item['preu_unitari'] ?? 0) * ($item['quantitat'] ?? 1);
                }
            }
        }
    }
    return [$order, $items];
}

/**
 * Calcula los indicadores de la cuenta.
 *
 * @param int $userId ID de la cuenta.
 * @return array Totales del panel del cliente.
 */
function clientDashboardTotals(int $userId): array
{
    // Estadístiques del client
    $ordersCount = 0;
    $favoritesCount = 0;
    $totalSpent = 0.0;

    try {
        $pdo = Database::getConnection();
        if ($pdo) {
            // Verificar taules
            $hasOrders = Database::hasTable($pdo, 'pedidos');
            $hasFavorites = Database::hasTable($pdo, 'favoritos');

            if ($hasOrders) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE usuari_id = :uid");
                $stmt->execute([':uid' => $userId]);
                $ordersCount = (int) $stmt->fetchColumn();

                $stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM pedidos WHERE usuari_id = :uid AND estat != 'cancel·lat'");
                $stmt->execute([':uid' => $userId]);
                $totalSpent = (float) ($stmt->fetchColumn() ?? 0.0);
            }
            if ($hasFavorites) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM favoritos WHERE usuari_id = :uid");
                $stmt->execute([':uid' => $userId]);
                $favoritesCount = (int) ($stmt->fetchColumn() ?? 0);
            }
        }
    } catch (Throwable $e) {
        error_log("Error client dashboard: " . $e->getMessage());
    }
    return [$ordersCount, $favoritesCount, $totalSpent];
}
