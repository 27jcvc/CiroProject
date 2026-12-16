<?php
// Gestiona los métodos de pago del panel. La vista ClientPayments.php presenta las opciones y los formularios de la cuenta.
// Recibe formularios del panel. El modelo filtra por cuenta y solo conserva el número enmascarado.

// Carga las consultas para los métodos de pago de la cuenta.
require_once __DIR__ . '/../../../model/PaymentsModel.php';
$userId = (int) $_SESSION['user_id'];
$action = $_GET['pay_action'] ?? 'list';
// Processar eliminació
if ($action === 'delete' && isset($_GET['id'])) {
    // La eliminación solo se procesa por POST, después de la validación común del panel.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php?action=client&client_page=payments');
    }
    $id = (int) $_GET['id'];
    // La operación recibe la cuenta de la sesión para limitar el borrado a los métodos de pago de su
    // titular.
    deleteClientPayment($userId, $id);
    redirect('index.php?action=client&client_page=payments');
}

// Processar afegir/actualitzar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'create' || $action === 'edit')) {
    $tipus = $_POST['tipus'] ?? 'targeta';
    $titular = trim($_POST['titular'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $expiracio = $_POST['expiracio'] ?? '';
    $es_principal = isset($_POST['es_principal']) ? 1 : 0;

    if ($titular && $numero && $expiracio) {
        // Solo se conservan visibles los cuatro últimos caracteres. La longitud de la máscara nunca puede ser negativa.
        $numeroMasked = str_repeat('•', max(0, strlen($numero) - 4)) . substr($numero, -4);

        if ($action === 'create' || isset($_GET['id'])) {
            saveClientPayment($userId, $action === 'create' ? null : (int) $_GET['id'], [$tipus, $titular, $numeroMasked, $expiracio, $es_principal]);
        }
        redirect('index.php?action=client&client_page=payments');
    }
}

$paymentMethods = listClientPayments($userId);
$editMethod = null;
if (($action === 'edit' || $action === 'view') && isset($_GET['id'])) {
    foreach ($paymentMethods as $pm) {
        if ($pm['id'] == $_GET['id']) {
            $editMethod = $pm;
            break;
        }
    }
}

return compact('action', 'editMethod', 'paymentMethods');
