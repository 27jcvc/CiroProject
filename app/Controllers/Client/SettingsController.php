<?php
// Gestiona los datos y la seguridad de la cuenta. Las preferencias de compra se procesan por separado en PreferencesController.
// Separa las operaciones de perfil, cambio de contraseña y baja. La cuenta procede de la sesión.

// Datos del perfil del cliente.
require_once __DIR__ . '/../../../model/AccountModel.php';
$userId = (int) $_SESSION['user_id'];
$action = $_GET['settings_action'] ?? 'profile';


$user = clientProfile($userId);
if (!in_array($action, ['profile', 'password', 'delete_account'], true)) renderSiteError(404);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'profile') {
        $errors = [];
        foreach (['nom', 'email', 'telefon'] as $field) {
            if (isset($_POST[$field]) && is_string($_POST[$field])) {
                $user[$field] = trim($_POST[$field]);
            }
        }
        $phone = $user['telefon'] ?? '';
        // Compartir la validación del perfil permite comprobar los campos en el servidor aunque se omita
        // el formulario.
        $errors = \App\Services\AccountRules::profile($user, $userId);
        if (!$errors) {
            updateClientProfile($user['nom'], $user['email'], $userId, $phone);
            $_SESSION['user_nom'] = $user['nom'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['client_flash'] = ['type'=>'success', 'message'=>'Perfil actualitzat correctament.'];
            redirect('index.php?action=client&client_page=settings&settings_action=profile', 303);
        }
    } elseif ($action === 'password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $errors = \App\Services\AccountRules::changePassword($userId, $currentPassword, $newPassword, $confirmPassword);
        if (!$errors) {
            \App\Services\RememberMe::clearCookie();
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['client_flash'] = ['type' => 'success', 'message' => 'Contrasenya actualitzada correctament.'];
            redirect('index.php?action=client&client_page=settings&settings_action=password', 303);
        }
    } elseif ($action === 'delete_account') {
        $confirm = $_POST['confirm_delete'] ?? '';
        if ($confirm === 'ELIMINAR') {
            // Eliminar usuari (cascade eliminarà tokens, adreces, etc.)
            deleteClientAccount($userId);

            // Tancar sessió
            session_destroy();
            redirect('index.php?action=home');
        } else {
            $errors[] = 'Has d\'escriure "ELIMINAR" per confirmar';
        }
    }
}

return compact('action', 'user') + ['errors' => $errors ?? null];
