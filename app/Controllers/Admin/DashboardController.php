<?php
// Prepara el resumen de la tienda al entrar en administración. AdminDashboard.php presenta los resultados dentro de AdminLayout.
/**
 * DashboardController.php - Panel de administración principal
 *
 * @package ProjectCiro\Controllers\Admin
 */

// Consultas de usuarios y sesiones recordadas.
require_once __DIR__ . '/../../../model/UserModel.php';
// Operaciones sobre una joya por su ID.
require_once __DIR__ . '/../../../model/ArticleModel.php';

// Carga las consultas para las cifras del panel y los últimos usuarios.
require_once __DIR__ . '/../../../model/AdminDashboardModel.php';
/** Entrega al panel los indicadores y altas recientes. */
class DashboardController {
    /**
     * Carga las estadísticas y muestra el panel de administración.
     *
     * @return void
     */
    public function index(): void {
        $dashboard = new AdminDashboardModel();
        // Estadísticas
        $stats = $dashboard->getStats();

        // Últimos usuarios
        $recentUsers = $dashboard->getRecentUsers();

        // capture devuelve el HTML como cadena para que el layout pueda colocar el resumen dentro del
        // panel.
        $adminContent = \App\Helpers\View::capture('admin/AdminDashboard', compact('stats', 'recentUsers'));
        \App\Helpers\View::render('admin/AdminLayout', compact('adminContent'));
    }
}
