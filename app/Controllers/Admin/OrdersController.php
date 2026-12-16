<?php
// Recoge página, estado y búsqueda para consultar pedidos. El modelo devuelve las filas y el total necesario para calcular la paginación.
// Carga las consultas para los pedidos de la tienda y sus filtros. require_once evita repetir la
// carga.
require_once __DIR__ . '/../../../model/AdminOrdersModel.php';
/**
 * OrdersController.php - Gestión de pedidos (admin)
 *
 * @package ProjectCiro\Controllers\Admin
 */

/** Gestiona los filtros y cambios de estado de pedidos. */
class OrdersController {
    /**
     * Prepara la vista de pedidos con los filtros actuales.
     *
     * @return void
     */
    public function index(): void {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $status = $_GET['status'] ?? '';
        // Al recortar los espacios del filtro, una búsqueda en blanco equivale a mostrar los pedidos sin
        // ese filtro.
        $search = trim($_GET['search'] ?? '');

        [$orders, $total] = listAdminOrders($page, $perPage, $search, $status);

        $totalPages = pageCount($total, $perPage);
        $statuses = ['pendent', 'confirmat', 'enviat', 'entregat', 'cancel·lat'];

        \App\Helpers\View::render('admin/AdminOrders', compact(
            'orders', 'total', 'page', 'totalPages', 'search', 'statuses', 'status'
        ));
    }

    /**
     * Procesa el cambio de estado de un pedido.
     *
     * @return void
     */
    public function updateStatus(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('index.php?action=admin&admin_page=orders');
        }

        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';

        $validStatuses = ['pendent', 'confirmat', 'enviat', 'entregat', 'cancel·lat'];
        if ($id <= 0 || !in_array($status, $validStatuses)) {
            redirect('index.php?action=admin&admin_page=orders');
        }

        updateOrderStatus($id, $status);

        redirect('index.php?action=admin&admin_page=orders');
    }
}
