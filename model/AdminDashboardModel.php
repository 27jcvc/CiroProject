<?php
// Consultas del resumen administrativo. getStats devuelve cifras generales y getRecentUsers aporta las cuentas recientes que se muestran en el panel.

/** Obtiene los indicadores y las altas recientes del panel. */
final class AdminDashboardModel
{
    /**
     * Resume las cifras de clientes, joyas, pedidos e ingresos que muestra el panel.
     *
     * @return array Estadísticas del panel.
     */
    public function getStats(): array {
        $pdo = Database::getConnection();
        if (!$pdo) return [
            'users' => 0,
            'products' => 0,
            'orders' => 0,
            'revenue' => 0.0
        ];

        try {
            $stats = [
                'users' => (int)$pdo->query("SELECT COUNT(*) FROM usuaris")->fetchColumn(),
                'products' => (int)$pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn(),
            ];

            // Verificar si existe tabla pedidos
            // La comprobación permite calcular las estadísticas disponibles aunque falte una tabla opcional.
            $hasOrders = Database::hasTable($pdo, 'pedidos');
            if ($hasOrders) {
                $stats['orders'] = (int)$pdo->query("SELECT COUNT(*) FROM pedidos")->fetchColumn();
                $stats['revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(total), 0) FROM pedidos WHERE estat != 'cancel·lat'")->fetchColumn();
            } else {
                $stats['orders'] = 0;
                $stats['revenue'] = 0.0;
            }

            return $stats;
        } catch (Throwable $e) {
            error_log("Error stats admin: " . $e->getMessage());
            return ['users' => 0, 'products' => 0, 'orders' => 0, 'revenue' => 0.0];
        }
    }

    /**
     * Consulta las últimas altas.
     *
     * @param int $limit Máximo de registros.
     * @return array Usuarios recientes hasta el límite solicitado.
     */
    public function getRecentUsers(int $limit = 5): array {
        $pdo = Database::getConnection();
        if (!$pdo) return [];

        try {
            $stmt = $pdo->query("SELECT id, nom, email, rol, created_at FROM usuaris ORDER BY created_at DESC LIMIT $limit");
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            error_log("Error recent users: " . $e->getMessage());
            return [];
        }
    }
}
