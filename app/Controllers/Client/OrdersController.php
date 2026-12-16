<?php
// Prepara el historial de compras de la cuenta. Al abrir una compra concreta interviene OrderDetailController.
// Normaliza los filtros y prepara la ventana de paginación que muestra el panel.

// Pedidos y artículos de la cuenta actual.
require_once __DIR__ . '/../../../model/ClientOrdersModel.php';
$userId = (int) $_SESSION['user_id'];

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;
$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['estat'] ?? 'all');
$allowedStatuses = ['enviat', 'entregat', 'cancel·lat'];
// La lista de estados admitidos evita trasladar al filtro del modelo valores arbitrarios de la
// URL.
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}
$summary = clientOrderSummary($userId, $page, $perPage, $search, $statusFilter);
$total = $summary['total'];
$totalPages = pageCount($total, $perPage);
$page = min($page, $totalPages);
$shownFrom = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;
$shownTo = min($page * $perPage, $total);

return $summary + compact('search', 'statusFilter', 'page', 'totalPages', 'shownFrom', 'shownTo');
