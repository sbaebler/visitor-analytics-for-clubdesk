# Clubdesk Analytics

Self-hosted, cookielose Besucherstatistiken für Websites auf [Clubdesk](https://www.clubdesk.com/).

![Dashboard Screenshot](docs/dashboard.png)

## Voraussetzungen
- PHP 8.1+
- MariaDB 10.4+ oder MySQL 8+
- PHP-Extensions: `pdo_mysql`, `json`, `mbstring`
- Webhosting mit HTTPS (z.B. cyon.ch, Infomaniak, Hosttech)

## Stack
- PHP 8.x + MariaDB
- Vanilla JavaScript Tracking-Snippet (~100 Zeilen)
- Kein Cookie, kein Cookie-Banner (DSG-konform)

## Setup

### 1. Subdomain anlegen
- Subdomain anlegen (z.B. `stats.YOUR-DOMAIN.COM`)
- Document Root auf das `public/`-Verzeichnis zeigen lassen
- HTTPS/Let's Encrypt aktivieren

### 2. Datenbank anlegen
Im Hosting-Control-Panel eine MariaDB-Datenbank erstellen.

### 3. Konfiguration
```bash
cp config/config.sample.php config/config.php
```
`config/config.php` ausfüllen:
- DB-Zugangsdaten eintragen
- `salt` = langer, zufälliger String: `openssl rand -hex 32`
- `install_token` = beliebiges Passwort für einmaligen Setup-Aufruf
- `site_name` = Anzeigename im Dashboard (z.B. `"Mein Segelclub"`)
- `self_domain` = eigene Domain für Referrer-Filter (z.B. `"mein-club.ch"`)
- `allowed_origins` = CORS-Whitelist für den Tracker
- Passwort-Hash generieren:
  ```bash
  php -r "echo password_hash('DEIN_PASSWORT', PASSWORD_DEFAULT);"
  ```
  Als `password_hash` eintragen.

### 4. Datenbank-Schema importieren
phpMyAdmin (oder ein anderes DB-Tool) öffnen → die in Schritt 2 angelegte
Datenbank auswählen → **Importieren** → die Datei `setup/schema.sql` hochladen.

Alternativ via SSH:
```bash
mysql -u DEIN_DB_USER -p DEIN_DB_NAME < setup/schema.sql
```

(Optionaler SSH-Helfer, der die DB anlegt *und* das Schema importiert:
`php setup/install.php`.)

### 5. Tracker auf Clubdesk-Website einbinden

1. Im Browser [app.clubdesk.com](https://app.clubdesk.com) öffnen und ins **Webseiten-Modul** wechseln
2. Die gewünschte Website auswählen und oben auf **Einstellungen → Optionen** klicken
3. Im linken Menü unter **Code-Fragmente** auf **BODY-Ende** klicken
4. Folgenden Code einfügen:
```html
<script src="https://stats.YOUR-DOMAIN.COM/tracker.js" defer></script>
```
5. **Speichern**

Der Code wird damit automatisch auf allen Seiten der Website kurz vor `</body>` eingefügt.

**Hinweis:** Der Tracker erkennt automatisch, wenn eine Seite im Clubdesk-Editor geöffnet ist (`?edit=` Parameter), und sendet in diesem Fall keine Daten. Editor-Aufrufe werden also nicht mitgezählt.

### 6. Dashboard aufrufen
```
https://stats.YOUR-DOMAIN.COM/
```

### 7. Content-Change-Detection einrichten (optional)

Erkennt alle 30 Minuten Änderungen an allen Seiten gemäss Sitemap und
protokolliert sie – Grundlage für spätere Notification-E-Mails/Analysen.
Details: [`docs/content-change-detection.md`](docs/content-change-detection.md).

1. In `config/config.php` den Block `sitemap_monitor` ausfüllen (`sitemap_url`
   auf die eigene Sitemap zeigen lassen, ggf. `fallback_urls` ergänzen).
2. Cron-Job auf Cyon (cPanel) einrichten, analog zum Uptime-Monitor:
   ```
   Intervall: */30 * * * *
   Befehl:    /usr/local/bin/php /home/USER/public_html/stats/cron/check_changes.php
   ```
   (siehe Docblock in `cron/check_changes.php` für Details, z.B. PHP-Pfad prüfen).

### 8. Leiste auf der Startseite einrichten (optional)

Zeigt neueste und oft gelesene Beiträge direkt auf der Website, ohne sie zu verlängern.
Details und Einbettungscode: [`docs/startseite-modul.md`](docs/startseite-modul.md).

1. In `config/config.php` unter `beitrag_placements` die eigene Website als `start_url` eintragen.
2. Cron-Job auf Cyon (cPanel) stündlich einrichten:
   ```
   Intervall: 20 * * * *
   Befehl:    php -f /home/USER/public_html/stats/cron/check_placements.php
   ```
3. Den Einbettungscode als HTML-Block in Clubdesk einfügen.

Bestehende Installationen importieren zusätzlich `setup/migrate_view_throttle.sql`.

## Deployment mit GitHub Actions

Das enthaltene Workflow-Template (`.github/workflows/deploy.yml`) deployed via FTPS.
Folgende GitHub Secrets setzen:
- `FTP_HOST` – FTP-Server-Hostname
- `FTP_USER` – FTP-Benutzername
- `FTP_PASSWORD` – FTP-Passwort
- `FTP_SERVER_DIR` – Zielpfad auf dem Server (z.B. `/public_html/stats/`)

## Sicherheitshinweise
- `config/config.php` ist in `.gitignore` – nie committen
- `setup/` liegt ausserhalb des Document Roots (`public/`) und ist per `.htaccess` zusätzlich gesperrt – keine Aufräumschritte nötig
- Alle Security Headers sind in `.htaccess` gesetzt (HSTS, X-Frame, etc.)
- CORS beschränkt auf die konfigurierten `allowed_origins`
- IP-Adressen werden nie gespeichert (nur täglicher SHA-256-Hash)

## Datenschutz (DSG/DSGVO)
- Cookielos: kein Cookie-Banner erforderlich
- Kein Fingerprinting über Tage hinweg (täglicher Salt im Hash)
- Daten liegen auf eigenem Server

## Lizenz

MIT – siehe [LICENSE](LICENSE)
