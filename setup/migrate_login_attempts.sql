-- ============================================================
-- Migration: Login-Versuche (Brute-Force-Schutz)
-- Für bestehende Installationen. Ohne diese Tabelle funktioniert
-- der Login weiterhin, aber ohne Limit.
--
-- Ausführen in phpMyAdmin oder via Terminal:
--   mysql -u USER -p DBNAME < setup/migrate_login_attempts.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS login_attempts (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_hash      CHAR(64)  NOT NULL COMMENT 'SHA256(salt|login|IP) – keine Roh-IP gespeichert',
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_time (ip_hash, attempted_at),
    INDEX idx_attempted_at (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
