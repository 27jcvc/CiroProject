<?php
/**
 * Database.php - Configuración y conexión PDO segura
 * 
 * Implementa:
 * - Prepared statements con bindParam/bindValue
 * - Atributos PDO seguros (ERRMODE_EXCEPTION, EMULATE_PREPARES=false)
 * - Conexión con charset utf8mb4
 * 
 * @package ProjectCiro\Config
 * @author Ciro Team
 * @version 1.0
 */

// FIX: si config/.env falta o no se puede leer, parse_ini_file() devolvía false y se generaban warnings al acceder a $env['...']. Ahora se valida la existencia y se usa un array vacío como fallback.
$envPath = __DIR__ . '/.env';
// La comprobación is_file permite prescindir del archivo local cuando la configuración procede del
// entorno.
$env = is_file($envPath) ? (parse_ini_file($envPath) ?: []) : [];

// Lee una variable de entorno (getenv con fallback a $_ENV/$_SERVER). Devuelve null si no existe o está vacía.
$readEnv = static function (string $key): ?string {
    $value = getenv($key);
    if ($value === false || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
    }
    return (is_string($value) && $value !== '') ? $value : null;
};

// Constantes de configuración: variables de entorno (Railway MYSQL*) > config/.env > valores por defecto
if (!defined('HOST')) {
    define('HOST', $readEnv('MYSQLHOST') ?? $readEnv('HOST') ?? ($env['HOST'] ?? 'localhost'));
}
if (!defined('PORT')) {
    define('PORT', $readEnv('MYSQLPORT') ?? ($env['PORT'] ?? '3306'));
}
if (!defined('DBNAME')) {
    define('DBNAME', $readEnv('MYSQLDATABASE') ?? $readEnv('DBNAME') ?? ($env['DBNAME'] ?? ''));
}
if (!defined('USER')) {
    define('USER', $readEnv('MYSQLUSER') ?? $readEnv('USER') ?? ($env['USER'] ?? 'root'));
}
if (!defined('PASS')) {
    define('PASS', $readEnv('MYSQLPASSWORD') ?? $readEnv('PASS') ?? ($env['PASS'] ?? ''));
}
unset($readEnv);

/**
 * Clase Database - Gestión de conexiones PDO
 * 
 * Proporciona métodos estáticos para obtener y cerrar conexiones PDO
 * configuradas de forma segura para prevenir inyección SQL.
 * 
 * Archivos SQL:
 * - db_schema.sql: Estructura de la BD (tablas, índices, FKs)
 * - db_seed.sql: Datos iniciales / de ejemplo
 */
class Database
{
    /**
     * Comprueba las tablas opcionales en instalaciones con esquemas anteriores.
     *
     * @param PDO $connection Conexión del modelo.
     * @param string $table Nombre interno de la tabla.
     * @return bool Indica si el esquema contiene una coincidencia.
     * @throws PDOException Si MySQL rechaza la consulta.
     */
    public static function hasTable(PDO $connection, string $table): bool
    {
        return (bool) $connection->query('SHOW TABLES LIKE ' . $connection->quote($table))->fetchColumn();
    }

    /**
     * Obtiene una conexión PDO configurada de forma segura
     * Configura atributos críticos de seguridad:
     * - ATTR_ERRMODE => EXCEPTION: lanza excepciones en errores
     * - ATTR_EMULATE_PREPARES => false: usa prepared statements nativos
     * - ATTR_DEFAULT_FETCH_MODE => FETCH_ASSOC: arrays asociativos por defecto
     * @throws PDOException Si hay error de conexión (modo ERRMODE_EXCEPTION)
     *
     * @return PDO|null Conexión PDO o null.
     */
    public static function getConnection(): ?PDO
    {
        try {
            $dsn = "mysql:host=" . HOST . ";port=" . PORT . ";dbname=" . DBNAME . ";charset=utf8mb4";

            $connexio = new PDO($dsn, USER, PASS, [
                // Seguridad: excepciones en lugar de errores silenciosos
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                // Seguridad: prepared statements nativos (no emulados) - evita inyección SQL
                PDO::ATTR_EMULATE_PREPARES => false,
                // Fetch por defecto como array asociativo
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // MySQL: desactivar buffer de resultados para consultas grandes
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
            ]);

            return $connexio;

        } catch (PDOException $e) {
            // En producción: loguear, no mostrar al usuario
            error_log("Error de conexión PDO: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Cierra la conexión PDO
     * Asignar null a la variable PDO cierra la conexión y libera recursos.
     *
     * @param PDO|null $connexio Conexión que se libera por referencia.
     * @return bool Resultado del cierre.
     */
    public static function close(?PDO &$connexio): bool
    {
        if ($connexio === null) {
            return false;
        }
        // FIX: antes se asignaba null a una copia local (paso por valor), por lo que la conexión seguía abierta. Al recibir el parámetro por referencia, asignar null sí libera la conexión PDO.
        $connexio = null;
        return true;
    }

    /**
     * Inicializa la base de datos completa: esquema + datos semilla
     * Ejecuta en orden:
     * 1. db_schema.sql - Estructura de la BD (tablas, índices, FKs)
     * 2. db_seed.sql - Datos iniciales / de ejemplo
     *
     * @return void
     */
    public static function inicialize(): void
    {
        $dsn = "mysql:host=" . HOST . ";charset=utf8mb4";
        $cn = new PDO($dsn, USER, PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        // FIX: además de usuaris se comprueba password_resets, para que las instalaciones existentes reciban la tabla nueva sin volver a ejecutar el seed (que sobrescribiría datos).
        $stmt = $cn->prepare(
            "SELECT
                SUM(table_name = 'usuaris') AS has_users,
                SUM(table_name = 'password_resets') AS has_resets
             FROM information_schema.tables
             WHERE table_schema = :db AND table_name IN ('usuaris', 'password_resets')"
        );
        $stmt->bindValue(':db', DBNAME, PDO::PARAM_STR);
        $stmt->execute();
        $tables = $stmt->fetch() ?: ['has_users' => 0, 'has_resets' => 0];

        if (!empty($tables['has_users'])) {
            if (empty($tables['has_resets'])) self::runSchema();
            self::ensureFields($cn, 'articles', [
                'categoria' => "VARCHAR(60) NOT NULL DEFAULT ''",
                'diametres' => "VARCHAR(100) NOT NULL DEFAULT ''",
                'galeria' => 'TEXT NULL',
                'material' => 'VARCHAR(120) NULL',
                'pedra' => 'VARCHAR(120) NULL',
                'creada_el' => 'DATETIME NULL',
            ]);
            self::ensureFields($cn, 'usuaris', [
                'telefon' => 'VARCHAR(20) NULL',
                'diametre_anell' => 'DECIMAL(3,1) NULL',
                'ordre_botiga' => "VARCHAR(16) NOT NULL DEFAULT 'new'",
                'joies_pagina' => 'TINYINT UNSIGNED NULL',
            ]);
            return;
        }

        self::runSchema();
        self::runSeed();
    }

    // CREATE TABLE IF NOT EXISTS no actualiza la tabla de una instalación anterior.
    /**
     * Completa tablas de instalaciones anteriores sin volver a crear sus filas.
     * Los nombres y tipos proceden del esquema que define la aplicación.
     *
     * @param PDO $cn Conexión a la base de datos.
     * @param string $name Nombre completo, por ejemplo Ana Puig.
     * @param array $columns Definiciones de columnas, por ejemplo nombre y tipo SQL.
     * @return void
     */
    private static function ensureFields(PDO $cn, string $name, array $columns): void
    {
        $table = '`' . str_replace('`', '``', DBNAME) . '`.`' . $name . '`';
        // SHOW COLUMNS devuelve varios datos por campo. Solo necesitamos la primera
        // columna del resultado, que contiene los nombres de los campos existentes.
        $existing = $cn->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_COLUMN);
        $changes = [];
        // array_flip convierte los nombres en claves. Así array_diff_key devuelve
        // únicamente las definiciones que todavía faltan en esta instalación.
        foreach (array_diff_key($columns, array_flip($existing)) as $name => $type) {
            $changes[] = "ADD COLUMN `$name` $type";
        }
        if ($changes) {
            try {
                $cn->exec("ALTER TABLE $table " . implode(', ', $changes));
            } catch (PDOException $e) {
                // Otra petición puede haber completado la misma migración.
                // MySQL usa 1060 para una columna duplicada. En ese caso volvemos a leer
                // la tabla y solo continuamos si ya existen todos los campos previstos.
                if (($e->errorInfo[1] ?? 0) !== 1060) throw $e;
                $now = $cn->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_COLUMN);
                if (array_diff(array_keys($columns), $now)) throw $e;
            }
        }
    }

    /**
     * Ejecuta solo el esquema de la base de datos (db_schema.sql)
     * Crea tablas, índices, foreign keys, etc.
     *
     * @return void
     */
    public static function runSchema(): void
    {
        self::executeSqlFile('db_schema.sql');
    }

    /**
     * Ejecuta solo los datos semilla (db_seed.sql)
     * Inserta datos iniciales / de ejemplo
     *
     * @return void
     */
    public static function runSeed(): void
    {
        self::executeSqlFile('db_seed.sql');
    }

    /**
     * Ejecuta un archivo SQL
     *
     * @param string $filename Nombre del archivo SQL.
     * @return void
     */
    private static function executeSqlFile(string $filename): void
    {
        try {
            $dsn = "mysql:host=" . HOST . ";port=" . PORT . ";dbname=" . DBNAME . ";charset=utf8mb4";
            $connexio = new PDO($dsn, USER, PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            $sqlPath = __DIR__ . '/' . $filename;

            if (file_exists($sqlPath)) {
                $sql = file_get_contents($sqlPath);
                $connexio->exec($sql);
            } else {
                error_log("Archivo SQL no encontrado: " . $sqlPath);
            }

            self::close($connexio);

        } catch (PDOException $e) {
            error_log("Error ejecutando $filename: " . $e->getMessage());
        }
    }
}
