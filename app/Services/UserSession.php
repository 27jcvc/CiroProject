<?php
// Punto común para iniciar la sesión de una cuenta. start prepara la identidad que consultarán los controladores en las siguientes peticiones.
namespace App\Services;

/** Crea la misma identidad tras login, registro o recuperación de la cookie. */
final class UserSession
{
    /**
     * Inicializa la sessió con la identidad del usuario.
     *
     * @param array $user Datos de la cuenta autenticada, como id, nom y rol.
     * @return void
     */
    public static function start(array $user): void
    {
        // Al autenticar al usuario se cambia el identificador para que el de la sesión anónima deje de dar
        // acceso a la cuenta.
        session_regenerate_id(true);
        // Los intentos fallidos pertenecen al acceso anterior. Si la entrada procede de una
        // cookie, RememberMe::restore vuelve a marcar la sesión después de llamar a start.
        unset($_SESSION['loginTries'], $_SESSION['remember_me']);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_nom'] = $user['nom'] ?? '';
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_rol'] = $user['rol'] ?? 'user';
        // Ambos relojes arrancan juntos. login_time representa el inicio y last_activity
        // permite medir el tiempo de inactividad por separado.
        $_SESSION['login_time'] = $_SESSION['last_activity'] = time();
    }
}
