<?php
// Gestiona la solicitud de recuperación. Para seguir el recorrido desde el formulario, empieza en ForgotPasswordController y busca la llamada a request.
namespace App\Services;

/** Coordina la emisión y entrega del enlace de recuperación. */
final class PasswordRecovery
{
    // El dominio del enlace procede de la configuración, nunca de la cabecera Host.
    /**
     * Tramita la solicitud de recuperación por correo.
     *
     * @param string $email Correo de la cuenta, por ejemplo ana@example.com.
     * @return bool Resultado de la tramitación.
     */
    public static function request(string $email): bool
    {
        $path = dirname(__DIR__, 2) . '/config/.env';
        $config = is_file($path) ? parse_ini_file($path, false, INI_SCANNER_RAW) : [];
        // Quitar la barra final permite concatenar /index.php tanto si APP_URL incluye esa barra como si
        // la omite.
        $base = rtrim($config['APP_URL'] ?? '', '/');
        $from = $config['MAIL_FROM'] ?? '';
        $loopback = ['127.0.0.1', '::1'];
        $local = $base === '' && in_array($_SERVER['SERVER_ADDR'] ?? '', $loopback, true)
            && in_array($_SERVER['REMOTE_ADDR'] ?? '', $loopback, true);
        if ($local) {
            $base = 'http://localhost/ProjectCiro';
        } elseif (!filter_var($base, FILTER_VALIDATE_URL) || parse_url($base, PHP_URL_SCHEME) !== 'https'
            || !filter_var($from, FILTER_VALIDATE_EMAIL) || !is_callable('mail')) {
            error_log('Ciro: configurar APP_URL, MAIL_FROM y el transporte de correo de PHP.');
            return false;
        }

        // La respuesta pública es la misma aunque la dirección no esté registrada.
        $token = createPasswordResetToken($email);
        if (!$token) return true;
        $url = $base . '/index.php?action=forgot-password&step=reset&token=' . $token;
        $subject = 'Ciro - Recuperar la contrasenya';
        $body = "Per triar una contrasenya nova, obre aquest enllaç:\r\n\r\n$url\r\n\r\n"
            . "L'enllaç caduca en una hora i només es pot utilitzar una vegada.\r\n"
            . "Si no ho has sol·licitat, ignora aquest missatge.";
        $sent = false;
        try {
            if ($local) {
                // Buzón de pruebas fuera de la raíz pública de Apache.
                $dir = sys_get_temp_dir() . '/ProjectCiro-mail';
                if (is_dir($dir) || mkdir($dir, 0700, true)) {
                    foreach (glob($dir . '/reset-*.eml') ?: [] as $old) {
                        // Comparamos la última modificación del correo temporal con la hora actual menos 3600
                        // segundos. Solo se eliminan archivos de más de una hora.
                        if (filemtime($old) < time() - 3600) unlink($old);
                    }
                    $file = $dir . '/reset-' . bin2hex(random_bytes(12)) . '.eml';
                    $message = "To: $email\r\nSubject: $subject\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n$body";
                    // file_put_contents devuelve los bytes escritos. Compararlos con strlen permite detectar
                    // una escritura parcial incluso si el mensaje contiene caracteres de varios bytes.
                    $sent = file_put_contents($file, $message, LOCK_EX) === strlen($message);
                }
            } else {
                $sent = mail($email, $subject, $body, [
                    'From' => "Ciro <$from>",
                    'Content-Type' => 'text/plain; charset=UTF-8',
                ]);
            }
        } catch (\Throwable $e) {
            $sent = false;
        }
        // Si falla la entrega, invalidamos el enlace y registramos el fallo sin revelar al visitante si existe la cuenta.
        if (!$sent) {
            deletePasswordResetToken($token);
            error_log('Ciro: no se pudo entregar el mensaje de recuperación.');
        }
        return true;
    }
}
