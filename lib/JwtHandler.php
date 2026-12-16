<?php
// Utilidades para los tokens de la API. Leer el contenido de un token y verificar su validez son pasos distintos.
/**
 * JwtHandler.php - Manejo de JSON Web Tokens (JWT)
 * 
 * Implementa generación, validación y refresco de tokens JWT
 * usando algoritmo HS256 (HMAC SHA-256).
 * 
 * @package ProjectCiro\Lib
 * @author Ciro Team
 * @version 1.0
 */

/** Firma y valida las credenciales JWT de la API. */
class JwtHandler {
    // FIX: la clave secreta estaba hardcodeada en el repositorio, así que cualquiera podía firmar tokens válidos. Ahora se lee de JWT_SECRET (entorno) o de config/.jwt_secret, que se genera aleatoriamente y no se versiona.
    private static ?string $secretKey = null;

    /**
     * Obtiene la clave para firmar los tokens.
     *
     * @return string Clave privada de la aplicación.
     * @throws \RuntimeException Si no hay clave de firma ni se puede crear.
     */
    private static function getSecretKey(): string {
        if (self::$secretKey !== null) {
            return self::$secretKey;
        }

        // Leer la clave del entorno permite que cada despliegue use su propio secreto sin incluirlo en el
        // repositorio.
        $envSecret = getenv('JWT_SECRET');
        if ($envSecret === false || $envSecret === '') {
            $envSecret = $_ENV['JWT_SECRET'] ?? $_SERVER['JWT_SECRET'] ?? '';
        }
        if (is_string($envSecret) && $envSecret !== '') {
            return self::$secretKey = $envSecret;
        }

        $secretFile = __DIR__ . '/../config/.jwt_secret';
        if (is_file($secretFile)) {
            $fileSecret = trim((string) file_get_contents($secretFile));
            if ($fileSecret !== '') {
                return self::$secretKey = $fileSecret;
            }
        }

        $newSecret = bin2hex(random_bytes(32));
        if (@file_put_contents($secretFile, $newSecret, LOCK_EX) !== false) {
            return self::$secretKey = $newSecret;
        }

        throw new RuntimeException('JWT_SECRET no configurada i no es pot crear config/.jwt_secret');
    }

    // Algoritmo de firma
    private const ALGORITHM = 'HS256';
    
    // Issuer (emisor del token)
    private const ISSUER = 'ciro-jewelry';
    
    // Audiencia
    private const AUDIENCE = 'ciro-clients';

    /**
     * Genera un nuevo JWT
     *
     * @param array $payload Datos que se firmarán, por ejemplo ['id' => 7].
     * @param int $ttl Duración del token en segundos.
     * @return string JWT generado.
     */
    public static function generate(array $payload, int $ttl = 86400): string {
        $now = time();
        
        // Header
        $header = [
            'typ' => 'JWT',
            'alg' => self::ALGORITHM
        ];
        
        // array_merge da prioridad al segundo array si se repite una clave de texto.
        // Los controladores eligen los campos que pasan para evitar sobrescribir exp, iss o aud.
        $claims = array_merge([
            'iss' => self::ISSUER,           // Issuer
            'aud' => self::AUDIENCE,         // Audience
            'iat' => $now,                   // Issued at
            'nbf' => $now,                   // Not before
            'exp' => $now + $ttl,            // Expiration
            'jti' => bin2hex(random_bytes(16)) // JWT ID único
        ], $payload);
        
        // Base64URL permite transportar JSON dentro del token. Quien lo recibe puede leer
        // los datos, así que aquí no deben incluirse contraseñas ni secretos.
        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $claimsEncoded = self::base64UrlEncode(json_encode($claims));
        
        // Crear firma
        $signature = self::sign("$headerEncoded.$claimsEncoded");
        $signatureEncoded = self::base64UrlEncode($signature);
        
        return "$headerEncoded.$claimsEncoded.$signatureEncoded";
    }

    /**
     * Valida y decodifica un JWT
     *
     * @param string $token Token que se debe comprobar.
     * @return array|null Datos verificados o null.
     */
    public static function validate(string $token): ?array {
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            return null;
        }
        
        [$headerEncoded, $claimsEncoded, $signatureEncoded] = $parts;
        
        // La firma se calcula sobre los segmentos originales. Volver a serializar el JSON
        // podría cambiar sus bytes aunque los datos fueran equivalentes.
        $expectedSignature = self::sign("$headerEncoded.$claimsEncoded");
        $expectedSignatureEncoded = self::base64UrlEncode($expectedSignature);
        
        if (!hash_equals($expectedSignatureEncoded, $signatureEncoded)) {
            return null; // Firma inválida
        }
        
        // Decodificar payload
        $claimsJson = self::base64UrlDecode($claimsEncoded);
        if ($claimsJson === false) {
            return null;
        }
        
        $claims = json_decode($claimsJson, true);
        if (!$claims) {
            return null;
        }
        
        // Cada comprobación usa isset. Si falta un campo, se omite su comprobación.
        $now = time();
        
        // exp (expiration)
        if (isset($claims['exp']) && $claims['exp'] < $now) {
            return null; // Token expirado
        }
        
        // nbf (not before)
        if (isset($claims['nbf']) && $claims['nbf'] > $now) {
            return null; // Token no válido aún
        }
        
        // iss (issuer)
        if (isset($claims['iss']) && $claims['iss'] !== self::ISSUER) {
            return null; // Issuer inválido
        }
        
        // aud (audience)
        if (isset($claims['aud']) && $claims['aud'] !== self::AUDIENCE) {
            return null; // Audience inválido
        }
        
        return $claims;
    }

    /**
     * Refresca un token (genera uno nuevo con mismo payload pero nueva expiración)
     *
     * @param string $token Token que se debe comprobar.
     * @param int $ttl Duración del token en segundos.
     * @return string|null Token renovado o null.
     */
    public static function refresh(string $token, int $ttl = 86400): ?string {
        $claims = self::validate($token);
        if (!$claims) {
            return null;
        }
        
        // generate conserva las claves recibidas. Quitamos las fechas y el identificador
        // para que el nuevo token tenga su propio periodo de validez y un jti distinto.
        unset($claims['iat'], $claims['nbf'], $claims['exp'], $claims['jti']);
        
        return self::generate($claims, $ttl);
    }

    /**
     * Decodifica un token SIN validar firma (solo para debugging/inspección)
     *
     * @param string $token Token que se debe comprobar.
     * @return array|null Datos sin autenticar o null.
     */
    public static function decodeUnsafe(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        
        $claimsJson = self::base64UrlDecode($parts[1]);
        return $claimsJson ? json_decode($claimsJson, true) : null;
    }

    /**
     * Firma un string con HMAC SHA-256
     *
     * @param string $data Contenido que se va a firmar.
     * @return string Firma codificada.
     */
    private static function sign(string $data): string {
        // El último argumento pide los bytes de la firma para codificarlos directamente
        // en Base64URL sin pasar por una representación hexadecimal.
        return hash_hmac('sha256', $data, self::getSecretKey(), true);
    }

    /**
     * Codifica en Base64URL (RFC 4648 §5)
     *
     * @param string $data Datos que se codifican.
     * @return string Texto codificado.
     */
    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Decodifica desde Base64URL
     *
     * @param string $data Texto Base64 URL que se decodifica.
     * @return string|false Datos originales o false si falla.
     */
    private static function base64UrlDecode(string $data): string|false {
        // La codificación quitó el relleno. El resto indica cuántas posiciones del último
        // grupo de cuatro están ocupadas y permite calcular cuántos signos igual faltan.
        $padding = strlen($data) % 4;
        if ($padding) {
            $data .= str_repeat('=', 4 - $padding);
        }
        $data = strtr($data, '-_', '+/');
        // El modo estricto devuelve false ante caracteres ajenos al alfabeto Base64.
        // validate comprueba ese resultado antes de interpretar el JSON.
        return base64_decode($data, true);
    }
}
