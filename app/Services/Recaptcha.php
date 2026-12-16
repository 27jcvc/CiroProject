<?php
// La clave pública identifica el formulario en el navegador. El método verify comprueba la respuesta en el servidor.
// configured e isTest permiten distinguir la configuración disponible y el modo de prueba.

namespace App\Services;

/** Separa la verificación remota del modo de pruebas. */
final class Recaptcha
{
    private const ENDPOINT = 'https://www.google.com/recaptcha/api/siteverify';

    /**
     * Configura las claves del captcha y el modo de pruebas.
     *
     * @param string $siteKey Clave pública del formulario.
     * @param string $secretKey Clave secreta del servidor.
     * @param bool $testing true para activar el modo de pruebas.
     */
    public function __construct(
        private string $siteKey,
        private string $secretKey,
        private bool $testing = false
    ) {}

    /**
     * Construye el verificador con la configuración del proyecto.
     *
     * @return self Instancia configurada.
     */
    public static function configured(): self
    {
        $path = __DIR__ . '/../../config/.recaptcha.ini';
        // Comprobar primero la existencia del archivo permite tratar la configuración ausente sin provocar
        // un aviso de lectura.
        $config = is_file($path) ? (parse_ini_file($path, false, INI_SCANNER_RAW) ?: []) : [];
        $read = static fn(string $name): string => trim(getenv($name) ?: ($config[$name] ?? ''));
        $site = $read('RECAPTCHA_SITE_KEY');
        $secret = $read('RECAPTCHA_SECRET_KEY');

        // Las claves públicas de prueba de Google no ofrecen protección real.
        // Solo se permiten si el servidor y el navegador están en este equipo.
        $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            && in_array($_SERVER['SERVER_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:[0-9]+)?$/iD', $_SERVER['HTTP_HOST'] ?? '');
        if ($local && $read('RECAPTCHA_LOCAL_TEST') === '1' && $site === '' && $secret === '') {
            return new self('6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI', '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe', true);
        }
        return new self($site, $secret);
    }

    /**
     * Obtiene la clave que necesita el formulario.
     *
     * @return string Clave pública.
     */
    public function publicKey(): string
    {
        return $this->secretKey !== '' && function_exists('curl_init') ? $this->siteKey : '';
    }

    /**
     * Consulta el modo del verificador.
     *
     * @return bool true en pruebas.
     */
    public function isTest(): bool
    {
        return $this->testing;
    }

    /**
     * true = válido, false = rechazado, null = servicio no disponible.
     *
     * @param string $response Respuesta del captcha enviada por el navegador.
     * @return bool|null true si se acepta, false si se rechaza o null si no se pudo verificar.
     */
    public function verify(string $response): ?bool
    {
        if ($this->publicKey() === '') return null;
        if ($response === '') return false;

        $request = curl_init(self::ENDPOINT);
        if (!$request) return null;
        curl_setopt_array($request, [
            CURLOPT_POST => true,
            // Codificamos los campos del formulario para el cuerpo de la petición POST al servicio de
            // verificación.
            CURLOPT_POSTFIELDS => http_build_query(['secret' => $this->secretKey, 'response' => $response]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
        ]);
        $body = curl_exec($request);
        if ($body === false || curl_getinfo($request, CURLINFO_RESPONSE_CODE) !== 200) {
            return null;
        }
        $result = json_decode($body, true);
        if (!is_bool($result['success'] ?? null)) return null;
        if (array_intersect(['invalid-input-secret', 'missing-input-secret'], $result['error-codes'] ?? [])) {
            return null;
        }
        return $result['success'];
    }
}
