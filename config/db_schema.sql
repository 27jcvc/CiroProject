-- ============================================================================
-- 01_crear_bbdd.sql
-- Creación de la base de datos y estructura completa de tablas
-- Base de datos: pt04_julio_vazquez
-- ============================================================================

-- La base de datos la proporciona el servidor (MYSQLDATABASE); la conexión PDO ya la selecciona.
-- Asegura la codificación correcta de acentos, símbolos y del signo del euro.
SET NAMES utf8mb4;

-- ============================================================================
-- TABLA: articles (artículos / joyas)
-- ============================================================================
-- IF NOT EXISTS permite repetir la creación sin borrar datos. Los cambios en columnas de tablas
-- existentes requieren una migración.
CREATE TABLE IF NOT EXISTS `articles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `titol` VARCHAR(255) NOT NULL,
    `cos` TEXT NOT NULL,
    `preu` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `imatge` VARCHAR(500) NULL DEFAULT NULL,
    `disponible` TINYINT(1) NOT NULL DEFAULT 1,
    categoria VARCHAR(60) NOT NULL DEFAULT '',
    diametres VARCHAR(100) NOT NULL DEFAULT '',
    galeria TEXT NULL,
    material VARCHAR(120) NULL,
    pedra VARCHAR(120) NULL,
    creada_el DATETIME NULL,
    `stock` INT NOT NULL DEFAULT 0,
    UNIQUE KEY `uq_articles_titol` (`titol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: usuaris (usuarios)
-- Compatible con UserModel.php: nom, email, password, rol
-- ============================================================================
CREATE TABLE IF NOT EXISTS `usuaris` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,               -- Nombre completo (para mostrar)
    `email` VARCHAR(255) NOT NULL,             -- Email único para login
    `telefon` VARCHAR(20) NULL,
    `diametre_anell` DECIMAL(3,1) NULL,
    ordre_botiga VARCHAR(16) NOT NULL DEFAULT 'new',
    joies_pagina TINYINT UNSIGNED NULL,
    `password` VARCHAR(255) NULL DEFAULT NULL, -- Hash bcrypt (60 chars)
    `rol` ENUM('user', 'admin') NOT NULL DEFAULT 'user', -- Rol del usuario
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_usuaris_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: remember_tokens (funcionalidad "Recordar-me")
-- ============================================================================
CREATE TABLE IF NOT EXISTS `remember_tokens` (
    `selector` CHAR(32) NOT NULL,              -- Selector público (16 bytes hex)
    `user_id` INT NOT NULL,                    -- FK a usuaris.id
    `validator_hash` CHAR(64) NOT NULL,        -- Hash SHA-256 del validator (32 bytes hex)
    `expires` INT UNSIGNED NOT NULL,           -- Timestamp expiración (Unix time)
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`selector`),
    KEY `idx_remember_user` (`user_id`),
    KEY `idx_remember_expires` (`expires`),
    CONSTRAINT `fk_remember_user` FOREIGN KEY (`user_id`) REFERENCES `usuaris` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: password_resets (tokens de recuperación de contraseña)
-- ============================================================================
-- FIX: UserModel escribía en usuaris.reset_token/reset_token_expiry, columnas que no existían en el esquema, así que "olvidé mi contraseña" lanzaba PDOException. Se usa una tabla dedicada.
CREATE TABLE IF NOT EXISTS `password_resets` (
    `token_hash` CHAR(64) NOT NULL,            -- SHA-256 del token enviado al usuario
    `user_id` INT NOT NULL,                    -- FK a usuaris.id
    `expires` INT UNSIGNED NOT NULL,           -- Timestamp expiración (Unix time)
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`token_hash`),
    KEY `idx_password_resets_user` (`user_id`),
    KEY `idx_password_resets_expires` (`expires`),
    CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `usuaris` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: adreces (direcciones de envío y facturación)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `adreces` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuari_id` INT NOT NULL,
    `nom` VARCHAR(100) NOT NULL,
    `cognoms` VARCHAR(100),
    `adreca` VARCHAR(255) NOT NULL,
    `ciutat` VARCHAR(100) NOT NULL,
    `codi_postal` VARCHAR(10) NOT NULL,
    `provincia` VARCHAR(100),
    `pais` VARCHAR(100) DEFAULT 'Espanya',
    `telefon` VARCHAR(20),
    `es_principal` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_adreces_usuari` (`usuari_id`),
    CONSTRAINT `fk_adreces_usuari` FOREIGN KEY (`usuari_id`) REFERENCES `usuaris`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: metodes_pagament (métodos de pago guardados)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `metodes_pagament` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuari_id` INT NOT NULL,
    `tipus` ENUM('targeta','paypal','bizum','transferencia') DEFAULT 'targeta',
    `titular` VARCHAR(100) NOT NULL,
    `numero_masked` VARCHAR(20) NOT NULL,
    `expiracio` DATE NOT NULL,
    `es_principal` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_metodes_pagament_usuari` (`usuari_id`),
    CONSTRAINT `fk_metodes_pagament_usuari` FOREIGN KEY (`usuari_id`) REFERENCES `usuaris`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: favoritos (preferidos / lista de deseos)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `favoritos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuari_id` INT NOT NULL,
    `article_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_fav` (`usuari_id`, `article_id`),
    KEY `idx_favoritos_usuari` (`usuari_id`),
    CONSTRAINT `fk_favoritos_usuari` FOREIGN KEY (`usuari_id`) REFERENCES `usuaris`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_favoritos_article` FOREIGN KEY (`article_id`) REFERENCES `articles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: pedidos (comandas)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `pedidos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuari_id` INT NOT NULL,
    `usuari_nom` VARCHAR(100),
    `usuari_email` VARCHAR(255),
    `estat` ENUM('pendent','confirmat','enviat','entregat','cancel·lat') DEFAULT 'pendent',
    `subtotal` DECIMAL(10,2) DEFAULT 0,
    `cost_enviament` DECIMAL(10,2) DEFAULT 0,
    `descompte` DECIMAL(10,2) DEFAULT 0,
    `total` DECIMAL(10,2) NOT NULL,
    `metode_pagament` VARCHAR(50),
    `adreca_enviament` TEXT,
    `metode_enviament` VARCHAR(50),
    `tracking_number` VARCHAR(100),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `confirmed_at` TIMESTAMP NULL,
    `shipped_at` TIMESTAMP NULL,
    `delivered_at` TIMESTAMP NULL,
    `cancelled_at` TIMESTAMP NULL,
    KEY `idx_pedidos_usuari` (`usuari_id`),
    KEY `idx_pedidos_estat` (`estat`),
    KEY `idx_pedidos_data` (`created_at`),
    CONSTRAINT `fk_pedidos_usuari` FOREIGN KEY (`usuari_id`) REFERENCES `usuaris`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: pedido_items (detalle de líneas de pedido)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `pedido_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pedido_id` INT NOT NULL,
    `article_id` INT,
    `titol` VARCHAR(255) NOT NULL,
    `preu_unitari` DECIMAL(10,2) NOT NULL,
    `quantitat` INT NOT NULL DEFAULT 1,
    `subtotal` DECIMAL(10,2) NOT NULL,
    CONSTRAINT `fk_pedido_items_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pedido_items_article` FOREIGN KEY (`article_id`) REFERENCES `articles`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- EVENTO: Limpieza automática de tokens expirados (opcional, MySQL 5.1+)
-- ============================================================================
-- CREATE EVENT IF NOT EXISTS `cleanup_remember_tokens`
-- ON SCHEDULE EVERY 1 DAY
-- DO DELETE FROM `remember_tokens` WHERE `expires` < UNIX_TIMESTAMP();

-- ============================================================================
-- NOTAS:
-- 1. Ejecuta este archivo primero y después 02_inicializar_datos.sql.
-- 2. La validación de "un solo principal por usuario" en adreces y
--    metodes_pagament se gestiona en el código PHP de los controladores.
-- 3. Los valores de estado en `pedidos` están en catalán:
--    'pendent', 'confirmat', 'enviat', 'entregat', 'cancel·lat'.
-- ============================================================================
