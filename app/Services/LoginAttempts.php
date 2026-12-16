<?php
// Separa dos decisiones del acceso. requiresCaptcha indica si hay que pedir la prueba y authenticate procesa el intento de inicio de sesión.

namespace App\Services;

/** Gestiona el contador de fallos y decide cuándo pedir el captcha. */
final class LoginAttempts
{
    public const LIMIT = 3;

    /**
     * Decide si el siguiente intento de acceso necesita resolver el captcha.
     *
     * @return bool true si hay que resolver el captcha.
     */
    public static function requiresCaptcha(): bool
    {
        // Usar el mismo umbral para decidir cuándo pedir el desafío evita dispersar el número de intentos
        // por los formularios.
        return ($_SESSION['loginTries'] ?? 0) >= self::LIMIT;
    }

    /**
     * Un reto pendiente no es otro fallo de contraseña.
     * Solo se comprueban las credenciales cuando el reto exigido se ha superado.
     *
     * @param string $email Correo de la cuenta, por ejemplo ana@example.com.
     * @param string $password Contraseña introducida en el formulario.
     * @param string $token Respuesta del captcha del formulario.
     * @param callable $verifyCaptcha Función que comprueba la respuesta del captcha.
     * @param callable $verifyCredentials Función que contrasta el correo y la contraseña.
     * @return array Clave user al entrar o error si falla.
     */
    public static function authenticate(string $email, string $password, string $token,
        callable $verifyCaptcha, callable $verifyCredentials): array
    {
        if (self::requiresCaptcha()) {
            if ($token === '') return ['captcha' => 'Marca la casella de verificació.'];
            $valid = $verifyCaptcha($token);
            if ($valid !== true) {
                return ['captcha' => $valid === false
                    ? 'La verificació no és vàlida o ha caducat. Torna-ho a provar.'
                    : 'No s’ha pogut contactar amb el servei de verificació. Torna-ho a provar més tard.'];
            }
        }

        $validEmail = filter_var($email, FILTER_VALIDATE_EMAIL);
        $user = $validEmail && $password !== '' ? $verifyCredentials($email, $password) : false;
        if (!$user) {
            $_SESSION['loginTries'] = ($_SESSION['loginTries'] ?? 0) + 1;
            return ['error' => $validEmail ? 'Credencials incorrectes.' : 'Correu electrònic no vàlid.'];
        }

        unset($_SESSION['loginTries']);
        return ['user' => $user];
    }
}
