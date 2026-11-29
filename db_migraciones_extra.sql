-- =====================================================================
-- SISTEMA WEB ENTREGAPAQUETES — Migraciones "EXTRAS"
-- Aplicar tras db_schema_completo.sql
-- Base: EntregaPaquetes | MySQL 8.4+
-- =====================================================================

USE EntregaPaquetes;

-- Extra #5: rate limiting por IP (protección anti fuerza bruta distribuida)
CREATE TABLE IF NOT EXISTS intentos_ip (
    ip              VARCHAR(64) NOT NULL PRIMARY KEY,
    intentos        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_hasta DATETIME NULL,
    creado_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Extra #7: 2FA TOTP (secreto por usuario)
ALTER TABLE usuarios
    ADD COLUMN totp_secret VARCHAR(64) NULL DEFAULT NULL AFTER rol;
