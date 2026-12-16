<?php
// Prepara la consulta de clientes para el administrador. Para cambiar qué datos se muestran en pantalla, revisa AdminClients.php.
// Carga las consultas para el listado de cuentas de administración. require_once evita repetir la
// carga.
require_once __DIR__ . '/../../../model/AdminClientsModel.php';
/**
 * ClientsController.php - Gestión de clientes (admin)
 *
 * @package ProjectCiro\Controllers\Admin
 */

// Consultas de usuarios y sesiones recordadas.
require_once __DIR__ . '/../../../model/UserModel.php';

/** Coordina el listado y la baja de clientes del panel. */
class ClientsController {
    /**
     * Prepara y muestra el listado de clientes.
     *
     * @return void
     */
    public function index(): void {
        // La primera página es la 1. Este límite evita que el modelo calcule un desplazamiento negativo.
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $search = trim($_GET['search'] ?? '');

        [$users, $total] = listAdminClients($page, $perPage, $search);

        $totalPages = pageCount($total, $perPage);

        \App\Helpers\View::render('admin/AdminClients', compact(
            'users', 'total', 'page', 'totalPages', 'search'
        ));
    }

    /**
     * Procesa la baja del cliente seleccionado.
     *
     * @return void
     */
    public function delete(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('index.php?action=admin&admin_page=clients');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            redirect('index.php?action=admin&admin_page=clients');
        }

        deleteClient($id);

        redirect('index.php?action=admin&admin_page=clients');
    }
}
