<?php

namespace App\Services;

/** Reglas de la cuenta independientes de la sesión y de las respuestas HTTP. */
final class AccountRules
{
    /**
     * El registro muestra todos los errores juntos. Solo se consulta el correo
     * en la base de datos cuando los campos han pasado la validación.
     *
     * @param string $nom Nombre de registro.
     * @param string $email Correo sin espacios exteriores.
     * @param mixed $password Contraseña de registro.
     * @param mixed $confirmPassword Repetición de la contraseña.
     * @return array Errores en orden de presentación.
     */
    public static function registration(string $nom, string $email, mixed $password, mixed $confirmPassword): array
    {
        $errors = [];

        // Validaciones
        if ($nom === '' || strlen($nom) < 2) {
            $errors[] = "El nom ha de tenir almenys 2 caràcters.";
        } elseif (strlen($nom) > 100) {
            $errors[] = "El nom és massa llarg (màxim 100 caràcters).";
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Correu electrònic no vàlid.";
        } elseif (strlen($email) > 255) {
            $errors[] = "Correu electrònic massa llarg.";
        }

        // strlen mide bytes. Con UTF-8 una contraseña con tildes puede alcanzar el mínimo con menos
        // caracteres visibles.
        if ($password === '' || strlen($password) < 8) {
            $errors[] = "La contrasenya ha de tenir almenys 8 caràcters.";
        } elseif (strlen($password) > 72) {
            $errors[] = "La contrasenya és massa llarga (màxim 72 caràcters).";
        }

        if ($password !== $confirmPassword) {
            $errors[] = "Les contrasenyes no coincideixen.";
        }

        $parts = self::passwordParts($password);

        if (!$parts['upper']) {
            $errors[] = "La contrasenya ha de contenir almenys una majúscula.";
        }
        if (!$parts['lower']) {
            $errors[] = "La contrasenya ha de contenir almenys una minúscula.";
        }
        if (!$parts['digit']) {
            $errors[] = "La contrasenya ha de contenir almenys un número.";
        }

        if (empty($errors) && emailExists($email)) {
            $errors[] = "Aquest correu electrònic ja està registrat.";
        }
        return $errors;
    }

    /**
     * Al editar el perfil, el correo solo cuenta como duplicado si pertenece
     * a otra cuenta. El teléfono se comprueba únicamente si se ha rellenado.
     *
     * @param array $user Perfil con nom, email y telefon opcional.
     * @param int $userId ID de la cuenta actual.
     * @return array Errores de los campos del perfil.
     */
    public static function profile(array $user, int $userId): array
    {
        $errors = [];
        $phone = $user['telefon'] ?? '';
        if ($user['nom'] === '' || mb_strlen($user['nom']) > 100) {
            $errors[] = 'Escriu un nom de fins a 100 caràcters.';
        }
        if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El correu electrònic no és vàlid.';
        } elseif (emailUsedByAnotherAccount($user['email'], $userId)) {
            $errors[] = 'Aquest correu ja està registrat.';
        }
        if ($phone !== '' && (strlen($phone) > 20 || !preg_match('/^\+?[0-9 ()-]+$/D', $phone)
            || !preg_match('/^[0-9]{7,15}$/D', preg_replace('/\D/', '', $phone)))) {
            $errors[] = 'Escriu un telèfon de 7 a 15 dígits, amb el prefix internacional si cal.';
        }
        return $errors;
    }

    /**
     * Se pasa el hash anterior al modelo para que dos cambios simultáneos
     * de contraseña no se sobrescriban entre sí.
     *
     * @param int $userId ID de la cuenta actual.
     * @param mixed $currentPassword Contraseña actual.
     * @param mixed $newPassword Nueva contraseña.
     * @param mixed $confirmPassword Repetición de la contraseña.
     * @return array Lista vacía tras guardar o primer error detectado.
     */
    public static function changePassword(int $userId, mixed $currentPassword, mixed $newPassword, mixed $confirmPassword): array
    {
        $errors = [];
        $currentHash = clientPasswordHash($userId);
        $parts = is_string($newPassword) ? self::passwordParts($newPassword) : [];

        if (!$currentHash || !is_string($currentPassword) || !password_verify($currentPassword, $currentHash)) {
            $errors[] = 'La contrasenya actual és incorrecta.';
        } elseif (!is_string($newPassword) || mb_strlen($newPassword) < 8
            || !$parts['upper'] || !$parts['lower']
            || !$parts['digit']) {
            $errors[] = 'Utilitza almenys 8 caràcters amb una majúscula, una minúscula i un número.';
        } elseif (strlen($newPassword) > 72 || str_contains($newPassword, "\0")) {
            $errors[] = 'La contrasenya és massa llarga o conté caràcters no admesos.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'Les noves contrasenyes no coincideixen.';
        } elseif (password_verify($newPassword, $currentHash)) {
            $errors[] = 'Tria una contrasenya diferent de l’actual.';
        } elseif (updateClientPassword(password_hash($newPassword, PASSWORD_DEFAULT), $userId, expectedHash: $currentHash)) {
            return [];
        } else {
            $errors[] = 'No s’ha pogut actualitzar la contrasenya. Torna-ho a provar.';
        }
        return $errors;
    }

    /**
     * El alta indica qué falta en la contraseña. En ajustes se muestra un
     * único aviso, así que cada comprobación se devuelve por separado.
     *
     * @param string $password Contraseña recibida.
     * @return array Indicadores de mayúscula, minúscula y dígito.
     */
    private static function passwordParts(string $password): array
    {
        return [
            'upper' => (bool) preg_match('/[A-Z]/', $password),
            'lower' => (bool) preg_match('/[a-z]/', $password),
            'digit' => (bool) preg_match('/[0-9]/', $password),
        ];
    }
}
