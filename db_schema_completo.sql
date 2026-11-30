-- =====================================================================
-- SISTEMA WEB ENTREGAPAQUETES — Esquema completo de base de datos
-- Base: EntregaPaquetes | MySQL 8.4+ | PHP 8.3 (site/)
--
-- Incluye las 4 tablas que usa el código: usuarios, seguridad_log,
-- camionero y provincia (las dos últimas faltaban en db_schema_web.sql).
-- =====================================================================

-- CREATE DATABASE IF NOT EXISTS EntregaPaquetes
--  CHARACTER SET utf8mb4
--  COLLATE utf8mb4_unicode_ci;

-- USE EntregaPaquetes; 

-- ---------------------------------------------------------------------
-- Cuentas de acceso al sitio (bcrypt)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(60)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    rol             ENUM('admin','operador') NOT NULL DEFAULT 'operador',
    email           VARCHAR(120) NULL,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until    DATETIME NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Bitácora de eventos de seguridad (auditoría)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS seguridad_log (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    evento     VARCHAR(100)  NOT NULL,
    usuario    VARCHAR(60)   NULL,
    ip         VARCHAR(64)   NULL,
    user_agent VARCHAR(255)  NULL,
    detalle    TEXT          NULL,
    creado_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Camionero (módulo de mantenimiento). PK = cédula (clave natural).
-- Tipos/longitudes alineados con la validación de site/seguridad.php
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS camionero (
    cedula    VARCHAR(13)  NOT NULL PRIMARY KEY,
    pnombre   VARCHAR(10)  NOT NULL,
    snombre   VARCHAR(10)  NULL,
    papellido VARCHAR(12)  NOT NULL,
    sapellido VARCHAR(12)  NULL,
    telef     VARCHAR(15)  NOT NULL,
    provincia VARCHAR(15)  NOT NULL,
    distrito  VARCHAR(15)  NOT NULL,
    corregim  VARCHAR(15)  NOT NULL,
    calleave  VARCHAR(15)  NOT NULL,
    numcasa   INT UNSIGNED NOT NULL,
    salario   DECIMAL(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Provincia (catálogo para el <select> de insertar/modificar)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS provincia (
    codprov INT UNSIGNED NOT NULL PRIMARY KEY,
    nombre  VARCHAR(40)  NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Seed: provincias de Panamá
-- ---------------------------------------------------------------------
INSERT INTO provincia (codprov, nombre) VALUES
  (1, 'Bocas del Toro'),
  (2, 'Coclé'),
  (3, 'Colón'),
  (4, 'Chiriquí'),
  (5, 'Darién'),
  (6, 'Herrera'),
  (7, 'Los Santos'),
  (8, 'Panamá'),
  (9, 'Veraguas'),
  (10, 'Panamá Oeste')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

-- ---------------------------------------------------------------------
-- Seed: usuarios de prueba (hashes bcrypt de setup_users.sql)
-- ---------------------------------------------------------------------
INSERT INTO usuarios (username, password_hash, rol) VALUES
  ('admin',     '$2y$10$Yzb33iv4U5rmQho9zUwB.ODTWHiPK9j4DU2Oo6s1LG4M5IWm5M9Z.', 'admin'),
  ('operador',  '$2y$10$BsXaZbRpv.H3OnGOcyPk.eDX6JEYaFKpU0j2Nir6wHEjExI1459gy', 'operador')
ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), rol = VALUES(rol);
