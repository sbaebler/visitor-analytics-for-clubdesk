-- ============================================================
-- Migration: Zähl-Limit je IP und Beitrag (src/ViewThrottle.php)
-- Für bestehende Installationen. Ohne diese Tabelle zählt der
-- Tracker weiterhin alles, aber ohne Schutz gegen Hochklicken.
--
-- Rein additiv: legt eine neue Tabelle an, ändert und löscht nichts.
--
-- Ausführen in phpMyAdmin oder via Terminal:
--   mysql -u USER -p DBNAME < setup/migrate_view_throttle.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS view_throttle (
    key_hash CHAR(64)     NOT NULL PRIMARY KEY COMMENT 'SHA256(salt|Tag|Beitrag|IP) – keine Roh-IP gespeichert',
    day      DATE         NOT NULL,
    hits     INT UNSIGNED NOT NULL DEFAULT 0,
    INDEX idx_day (day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
