# Startseiten-Modul – Konzept

**Status:** Konzept, noch nichts umgesetzt. Stand 1. Januar 2027.

Ein Modul auf der Startseite von www.zurich-sailing.ch mit drei Bereichen:

1. **Meine Seiten** – selbst gemerkte Seiten, nur im eigenen Browser gespeichert
2. **Neueste Beiträge** – die 3 jüngsten, aus allen News-Blöcken der Website
3. **Oft gelesen** – Top 3 aus der Besucherstatistik

![Mockup Desktop](startseite-modul-desktop.jpg)

Das Mockup liegt auf der echten Startseite und verwendet echte Titel. «Oft gelesen» beruht darin
auf den Gesamtaufrufen; die Umsetzung verwendet 90 Tage (siehe unten).
Mobile Ansicht: [startseite-modul-mobile.jpg](startseite-modul-mobile.jpg).

## Empfehlung in Kürze

- **Einbindung per iframe** von `stats.zurich-sailing.ch`, in einem HTML-Block wie beim
  Regattakalender und beim Social Widget.
- **Platz:** neuer Abschnitt direkt unter dem Kopfbild.
- **Titel und Links kommen nur von der Website selbst**, nie aus den Tracking-Daten. Die Statistik
  bestimmt nur die Reihenfolge.
- **Die Merkliste verlässt den Browser nicht.** Kein Cookie, kein Konto, kein Eintrag in der
  Datenbank.
- **Zwei Etappen:** zuerst «Neueste» und «Oft gelesen», danach «Meine Seiten».

## Ausgangslage: die Startseite heute

Gemessen bei 1280 px (Desktop) und 390 px (Mobile) Breite, Position ab Seitenanfang:

| Abschnitt | Inhalt | Desktop | Mobile |
|---|---|---|---|
| `1000804` | Kopfbild mit Logo | 0 px | 0 px |
| `1000805` | «Vier Seen. 29 Clubs. Eine Leidenschaft.» | 529 px | 506 px |
| `1000806` | 4 Bilder | 895 px | 1016 px |
| `1000807` | Hall of Fame (Block `1002305`, 4 Kacheln) | 1151 px | 2006 px |
| `1000808` | Regattakalender (iframe, 900 px hoch) | 2611 px | 4345 px |
| `1000810` | News (Block `1002196`, 6 Kacheln) und Termine | 3959 px | 5708 px |
| `1000892` | Social Widget im Footer (iframe) | 5178 px | 7817 px |

**Die News beginnen erst nach rund fünf Bildschirmhöhen**, mobil nach fast sieben. Das Modul holt
sie nach oben. Direkt unter dem Kopfbild ist der Anfang ohne Scrollen sichtbar.

### Was die Website technisch vorgibt

| Befund (geprüft am 1. Januar 2027) | Folge |
|---|---|
| Beitragslinks ohne gültige Signatur `s=` liefern 404. Die Signatur hängt auch vom Block ab. | Links lassen sich nicht aus `/beitrag/ND…` bauen, sie müssen von der Website gelesen werden |
| `zurich-sailing.ch` antwortet mit 200 und leitet nicht auf `www` um | Speicher der Website wäre in zwei Hälften geteilt; Speicher unter `stats.` ist es nicht |
| HTML-Blöcke lassen iframe und Script zu (Social Widget, Regattakalender) | Einbindung ist erprobt |
| Das Social Widget steht auf allen 21 Unterseiten und auf Beitragsseiten | Der «Merken»-Knopf braucht keinen neuen Block in Clubdesk |
| Clubdesk sendet weder CSP noch `X-Frame-Options` | Nichts blockiert das Modul, aber auch nichts schützt die Seite vor eingebundenem Script |

### Was die Zahlen hergeben

Aufrufe insgesamt seit Trackingbeginn am 3. Juli 2026:

| Beiträge | Aufrufe | | Seiten | Aufrufe |
|---|---|---|---|---|
| Opti Team Race SM | 124 | | Zürichsee Langstrecken Cup | 3'720 |
| Teamgeist am Walensee | 70 | | Zurich Sailing Team | 1'189 |
| EM-Abenteuer Gdynia | 69 | | Junioren | 1'002 |
| Silbermedaille Adrian Koller | 65 | | Regionalverband Vorstand | 653 |
| Opti-WM in Tanger | 63 | | Mitgliederclubs | 443 |
| *Platz 6* | *41* | | | |

Daraus folgt:

- **Kein kurzes Zeitfenster.** Die sechs neusten Beiträge haben je 4 bis 13 Aufrufe. Eine
  «Top der Woche» würde von einzelnen Klicks entschieden.
- **Keine Zahlen im Modul.** Die Reihenfolge ist aussagekräftig, «12 Aufrufe» wirkt dagegen schwach.
- **Seiten und Beiträge nie in derselben Rangliste.** Die Seiten würden jeden Platz belegen. Sie
  dienen stattdessen als Vorschläge für «Meine Seiten».

## Einbindung: warum iframe

| Variante | Bewertung |
|---|---|
| **iframe** (empfohlen) | Vom Rest der Seite getrennt: kein Zugriff auf Clubdesk-Login, Formulare oder Inhalte. Eigenes Design, eigene CSP. Nachteil: Höhe muss gemeldet werden. |
| Script, das HTML in die Seite schreibt | Passt sich dem Design an, läuft aber mit vollen Rechten auf der Website. Ein Fehler im Modul wäre ein Fehler auf www.zurich-sailing.ch, auch für eingeloggte Mitglieder. |
| Von Hand gepflegter Clubdesk-Block | Keine Technik, aber auch keine Statistik und keine Personalisierung |

`tracker.js` läuft bereits als Script mit vollen Rechten auf der Website. Der Server
`stats.zurich-sailing.ch` ist deshalb schon heute besonders schützenswert. Das iframe vergrössert
dieses Risiko nicht, die Script-Variante würde mehr Code in dieselbe Lage bringen.

## Datenfluss

```
www.zurich-sailing.ch ──(Cron, stündlich)──> PlacementMonitor
   Titel, Datum, Link mit Signatur                 │
                                                   v
pageviews ──(nur Zählung)──> StartseiteFeed ──> var/startseite.json
                                                   │
                                                   v
                     startseite.php (iframe) <── localStorage im Browser
                                                   ^
                     widget.php «Merken» ──────────┘
```

1. `cron/check_placements.php` liest die Beiträge bereits heute von der Website, **verwirft aber
   Titel und Link**. Beides wird neu gespeichert.
2. Am Ende desselben Laufs schreibt `StartseiteFeed` eine Datei mit «Neueste», «Oft gelesen» und
   einem Katalog aller öffentlichen Seiten und Beiträge.
3. `startseite.php` liest nur diese Datei. Es gibt **keine Datenbankabfrage pro Besuch**. Fällt die
   Datenbank aus, zeigt das Modul den letzten Stand.

Der Cron läuft heute täglich um 04:20. Ein neuer Beitrag erschiene also erst am nächsten Tag, darum
neu stündlich. Das sind je Lauf rund 25 Abrufe mit Pausen dazwischen.

## Regeln für die Inhalte

### Neueste Beiträge
- Typ `ND` (News), sortiert nach `published_at`, höchstens 3
- Marke «Neu», wenn jünger als 14 Tage
- Keine Termine (`ED`): darunter sind Vorstandssitzungen, und der Regattakalender steht schon auf
  der Seite

### Oft gelesen
- Besuchertage (`COUNT(DISTINCT fingerprint)`) der letzten **90 Tage**, mindestens 10, höchstens 3
- Nur Beiträge, die beim letzten Lauf auf der Website standen
- Was schon unter «Neueste» steht, erscheint hier nicht nochmals
- **Klicks aus dem Modul selbst zählen nicht**, sonst hält sich die Top 3 selber oben. Sie sind
  erkennbar: im Test meldete der Browser als Herkunft `https://stats.zurich-sailing.ch/`.
- Erreichen weniger als 3 Beiträge die Schwelle, füllt die gesamte Laufzeit auf

```sql
SELECT url, COUNT(DISTINCT fingerprint) AS besuchertage
  FROM pageviews
 WHERE <BeitragStats::BASE>
   AND host IN ('www.zurich-sailing.ch', 'zurich-sailing.ch')
   AND created_at >= NOW() - INTERVAL 90 DAY
   AND COALESCE(referrer, '') NOT LIKE 'https://stats.zurich-sailing.ch/%'
 GROUP BY url
```

Die Abfrage gehört als Methode in `BeitragStats`, die Platzierungen werden wie bisher in PHP
zusammengeführt (kein JOIN, siehe `docs/beitrags-analyse.md`).

### Redaktionelle Kontrolle
`config['startseite']['ausblenden']` nimmt einzelne Beiträge aus dem Modul, zum Beispiel
`['ND1000043']`. Anzahl, Zeitfenster und Schwelle stehen ebenfalls in der Config.

## Meine Seiten

**Merken** geht auf zwei Wegen:
- Knopf «☆ Merken» im bestehenden Social Widget, neben «Gefällt mir» und «Teilen»
- «Anpassen» im Modul selbst: Auswahl aus allen Seiten, meistbesuchte zuoberst

Der zweite Weg ist nötig, weil das Widget ganz unten im Footer steht und dort leicht übersehen wird.

**Anzeige:** ganz vorne im Modul, höchstens 5 Einträge. Wer nichts gemerkt hat, sieht nur einen
kleinen Knopf «Seite merken», keinen leeren Kasten.

**Speicherung** im `localStorage` von `stats.zurich-sailing.ch`:

```json
{"v": 1, "items": ["/segelsport/breitensport/zlc", "/beitrag/ND1000056"]}
```

Gespeichert ist nur der normalisierte Schlüssel. Titel und Link liefert der Katalog. Drei Vorteile:
Links bleiben gültig, auch wenn sich Signaturen ändern. Manipulierte Einträge ohne Treffer im Katalog
werden nicht angezeigt. Und der Server erfährt nie, was jemand gemerkt hat.

Den Schlüssel bestimmt `widget.php` serverseitig mit `Social::normalizePageUrl()`. Es entsteht keine
dritte Implementierung der Normalisierung.

**Im Browser geprüft** (Chromium, Speichertrennung aktiv):

| Test | Ergebnis |
|---|---|
| Auf einer Unterseite gemerkt, auf der Startseite gelesen | funktioniert |
| Dasselbe auf `zurich-sailing.ch` ohne `www` | funktioniert |
| Fremde Website bettet das Modul ein | sieht die Merkliste nicht |
| Dasselbe mit `frame-ancestors` | Einbettung ganz blockiert |

**Grenzen, die auch im Modul stehen sollten:**
- Gilt pro Browser und Gerät, kein Abgleich zwischen Handy und Computer
- Safari löscht solche Daten, wenn die Website während sieben Tagen Safari-Nutzung nicht verwendet wird
  ([WebKit](https://webkit.org/tracking-prevention/)). Auf iPhone und Mac verschwindet die Merkliste
  bei seltenen Besuchen. Noch auf echten Geräten zu prüfen.
- Im privaten Modus ist sie nach dem Schliessen weg

Ein Abgleich über Geräte bräuchte ein Login und damit Personendaten auf dem Server. Das ist für
diesen Nutzen nicht verhältnismässig.

## IT-Sicherheit

| Risiko | Massnahme |
|---|---|
| **Fremder Text auf der Startseite.** `collect.php` nimmt Meldungen ohne Anmeldung an, auch den Seitentitel. Wer will, kann dort beliebige Titel eintragen. | Titel und Links **ausschliesslich** aus dem Abruf der Website. `pageviews` liefert nur Zahlen zu bereits bekannten Beiträgen. |
| **Interne Inhalte werden sichtbar.** Auch Aufrufe geschützter Seiten können in `pageviews` stehen. | Der Abruf erfolgt ohne Login. Was er nicht sieht, kommt nicht in den Katalog. |
| **Manipulierte Rangliste.** Wenige Aufrufe genügen für die Top 3. | Limit pro IP in `collect.php` nach dem Muster von `LoginThrottle`, Host-Filter, Mindestschwelle. Ganz verhindern lässt es sich nicht. Im schlimmsten Fall steht ein echter eigener Beitrag zu weit oben. |
| **XSS auf `stats.`** Dort läuft auch das Admin-Dashboard. Ein Script im Modul könnte mit den Rechten eines eingeloggten Admins handeln. | Strenge CSP ohne `unsafe-inline`, Ausgabe mit `htmlspecialchars()`, im JS nur `textContent`, nie `innerHTML` |
| **Clickjacking, fremde Einbettung** | `frame-ancestors` nur für die zwei eigenen Domains |
| **Modul leitet Besucher weg** | `sandbox`: Seitenwechsel nur nach Klick. Getestet: ein automatischer Versuch wurde blockiert. |
| **Gefährliche Links** | Der Cron speichert nur relative Links nach festem Muster (`/…?b=…&c=…&s=…`), kein `javascript:`, keine fremden Domains |
| **Gefälschte Nachrichten an die Website** | Empfänger prüft Herkunft und Absender, akzeptiert nur eine Zahl und begrenzt sie |
| **Überlast** | Statische Datei mit 5 Minuten Cache, keine Datenbank pro Besuch |

Header für `startseite.php`:

```
Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self';
  base-uri 'none'; form-action 'none';
  frame-ancestors https://www.zurich-sailing.ch https://zurich-sailing.ch
Cache-Control: public, max-age=300
```

Das globale `X-Frame-Options: DENY` in `.htaccess` braucht für diese Datei eine Ausnahme, wie heute
bei `widget.php`.

### Zuerst im bestehenden Widget zu beheben

Sobald `widget.php` die Merkliste bedient, gelten dafür dieselben Anforderungen:

- `X-Frame-Options: ALLOWALL` ist kein gültiger Wert, Browser ignorieren ihn. Heute kann jede
  Website das Widget einbetten. Lösung: `frame-ancestors` wie oben.
- Die CSP erlaubt `'unsafe-inline'`. Script in eine eigene Datei auslagern, `onclick`-Attribute
  ersetzen.
- Die Seiten-URL wird mit `json_encode()` ins Script geschrieben. `JSON_HEX_TAG` ergänzen, damit
  Zeichenfolgen wie `<!--<script>` das Widget nicht lahmlegen.

## Datenschutz

Die Merkliste ist ein Komfort, den die Person selbst auslöst, und bleibt auf ihrem Gerät. Das
spricht gegen ein Cookie-Banner. Art. 45c FMG verlangt aber Information über Zweck und
Ablehnungsmöglichkeit, wenn auf fremden Geräten Daten gespeichert werden. Das ist eine Einschätzung,
keine Rechtsberatung. Massgebend ist der
[Leitfaden des EDÖB](https://www.edoeb.admin.ch/dam/en/sd-web/brLL9rM3ny9d/Leitfaden%20des%20ED%C3%96B%20betreffend%20Datenbearbeitungen%20mittels%20Cookies%20und%20%C3%A4hnlichen%20Technologien%20V.%201.1%20vom%2006.10.2025_EN.pdf).

**Die Datenschutzerklärung erwähnt heute weder die Besucherstatistik noch die Likes.** Das sollte
unabhängig vom Modul ergänzt werden. Textvorschlag:

> **Besucherstatistik und Merkliste.** Wir messen die Nutzung unserer Website mit einer eigenen,
> cookielosen Statistik auf einem Server in der Schweiz. IP-Adressen speichern wir dabei nicht im
> Klartext, sondern nur als Prüfwert (Hash). Wenn Sie «Gefällt mir» anklicken, speichern wir
> einen solchen Prüfwert dauerhaft, damit Ihre Angabe erhalten bleibt. Seiten, die Sie sich merken,
> werden ausschliesslich in Ihrem Browser gespeichert und nicht an uns übermittelt. Sie können sie
> jederzeit im Modul oder in den Browsereinstellungen löschen.

Vor der Veröffentlichung den Serverstandort bestätigen.

## Code für Clubdesk

Neuer Abschnitt unter dem Kopfbild, darin ein HTML-Block:

```html
<iframe id="zs-start" src="https://stats.zurich-sailing.ch/startseite.php"
        title="Meine Seiten, neueste und oft gelesene Beiträge"
        sandbox="allow-scripts allow-same-origin allow-top-navigation-by-user-activation"
        style="border:0;width:100%;height:380px;display:block"></iframe>
<script>
(function () {
  var f = document.getElementById('zs-start');
  window.addEventListener('message', function (e) {
    if (e.origin !== 'https://stats.zurich-sailing.ch') return;
    if (e.source !== f.contentWindow) return;
    if (!e.data || e.data.source !== 'zs-startseite') return;
    var h = Number(e.data.height);
    if (h >= 0) f.style.height = Math.min(1400, h) + 'px';
  });
})();
</script>
```

- `allow-same-origin` ist für die Merkliste nötig. Unbedenklich, weil das Modul auf einer anderen
  Domain liegt als die Website.
- Die Links im Modul brauchen `target="_top"`.
- Im Mockup ist das Modul 374 px hoch, mobil 830 px.
- Ob Clubdesk das Attribut `sandbox` beim Speichern behält, ist noch zu prüfen: nach dem Einfügen im
  Seitenquelltext nachsehen.

## Umsetzung

**Etappe 1 – Neueste und Oft gelesen**

| Datei | Änderung |
|---|---|
| `setup/migrate_startseite.sql`, `schema.sql`, `install.php` | `beitrag_placements` um `title` und `link` ergänzen |
| `src/PlacementMonitor.php` | Link auslesen und prüfen, Titel und Link speichern |
| `src/BeitragStats.php` | Abfrage für «Oft gelesen» |
| `src/StartseiteFeed.php` (neu) | Auswahl, Katalog, Datei atomar schreiben |
| `cron/check_placements.php` | Feed am Ende schreiben. Bei 0 Treffern alte Datei behalten. |
| `public/startseite.php`, `assets/startseite.css`, `assets/startseite.js` (neu) | Darstellung |
| `public/collect.php` | Limit pro IP |
| `.htaccess`, `.gitignore`, `config.sample.php` | Ausnahme, `var/`, neue Einstellungen |

Auf Cyon: Migration in phpMyAdmin ausführen, Cron auf stündlich stellen. `var/` liegt ausserhalb von
`public/` und ist damit nicht direkt abrufbar.

**Etappe 2 – Meine Seiten**

| Datei | Änderung |
|---|---|
| `public/widget.php` | Sicherheitspunkte oben, danach Knopf «Merken» |
| `assets/merkliste.js` (neu) | Lesen und Schreiben, gemeinsam für Widget und Modul |
| `public/startseite.php` | Bereich «Meine Seiten», Auswahl «Anpassen» |
| Clubdesk | Datenschutzerklärung ergänzen, **vor** dem Einschalten |

**Abnahme**
- Titel mit HTML über `collect.php` einschleusen: erscheint nicht im Modul
- Alle Links im Modul liefern 200
- Einbettung auf einer fremden Domain: blockiert
- Datenbank gestoppt: Modul zeigt den letzten Stand
- Merken auf einer Unterseite, Anzeige auf der Startseite: Safari (iPhone, Mac), Chrome, Edge, Firefox
- Bedienung mit Tastatur, Ansicht bei 390 px

**Erfolg messen:** Aufrufe mit Herkunft `https://stats.zurich-sailing.ch/` sind Klicks aus dem Modul,
ohne zusätzliches Tracking. Das Dashboard zählt sie heute unter «Interne Navigation».

## Offene Entscheide

| Frage | Vorschlag |
|---|---|
| Top 3 oder Top 5? | Top 3. Mobil bleibt das Modul damit auf etwa einer Bildschirmhöhe. In der Config umstellbar. |
| Direkt unter dem Kopfbild oder nach dem Text «Vier Seen …»? | Unter dem Kopfbild, damit «Meine Seiten» ohne Scrollen sichtbar ist |
| News-Block weiter unten behalten? | Ja, er zeigt Anrisstexte und führt zum Archiv |
| Vorschaubilder? | Zuerst ohne. Die News-Kacheln haben heute auch keine. |
