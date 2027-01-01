# Startseiten-Modul – Konzept

**Status:** Etappe 1 («Neueste» und «Oft gelesen») und Etappe 2 («Meine Seiten», Schalter
`config['startseite']['merkliste']`) sind live.
Stand 1. Januar 2027.

Eine schmale Leiste am unteren Rand des Kopfbilds von www.zurich-sailing.ch. **Die Startseite wird
dadurch nicht länger.** Ein Klick öffnet drei Bereiche:

1. **Meine Seiten** – selbst gemerkte Seiten, nur im eigenen Browser gespeichert
2. **Neueste Beiträge** – die 3 jüngsten, aus allen News-Blöcken der Website
3. **Oft gelesen** – Top 3 aus der Besucherstatistik

![Desktop: oben geschlossen, unten geöffnet](startseite-modul-desktop.jpg)

![Mobile: links geschlossen, rechts geöffnet](startseite-modul-mobile.jpg)

Die Bilder zeigen Etappe 1 auf der echten Startseite. Titel und Daten sind echt, die Reihenfolge unter
«Oft gelesen» beruht auf Testdaten.

## Empfehlung in Kürze

- **Einbindung per iframe** von `stats.zurich-sailing.ch`, in einem HTML-Block wie beim
  Regattakalender und beim Social Widget.
- **Platz:** 50 px hohe Leiste im Kopfbild, in einem heute leeren Rand. Geöffnet legt sie sich über
  den Inhalt, statt ihn zu verschieben.
- **Titel und Links kommen nur von der Website selbst**, nie aus den Tracking-Daten. Die Statistik
  bestimmt nur die Reihenfolge.
- **Die Merkliste verlässt den Browser nicht.** Kein Cookie, kein Konto, kein Eintrag in der
  Datenbank.
- **Zwei Etappen:** zuerst «Neueste» und «Oft gelesen», danach «Meine Seiten».

## Ausgangslage: die Startseite heute

Gemessen vor der Umgestaltung (siehe «Kopfbereich der Startseite») bei 1280 px (Desktop) und 390 px
(Mobile) Breite, Position ab Seitenanfang:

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
sie nach oben, ohne Scrollen sichtbar.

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

## Platz und Gestaltung

Das Kopfbild (`1000804`) hat unten immer 50 px leeren Innenabstand, am Desktop wie mobil. Es kommt nur
auf der Startseite vor, die Unterseiten haben einen eigenen Kopf (`1000802`). Die Leiste füllt
genau diesen Rand.

| Variante | Startseite länger, Desktop | Mobile | Bewertung |
|---|---|---|---|
| **Leiste im Kopfbild** (empfohlen) | **0 px** | **0 px** | Sofort sichtbar, verschiebt nichts. Listen erst nach einem Klick. |
| Zweispaltig neben «Vier Seen …» | rund 100 px | rund 260 px | Liste immer offen, aber der Einleitungstext wird schmaler |
| Eigener Abschnitt mit offenen Listen | über 370 px | über 830 px | Am auffälligsten, drückt den Verbandstext aus dem Bild |

Die 0 px sind auf der echten Seite gemessen, geschlossen und geöffnet, bei 390, 820, 1280 und
1920 px Breite.

**Links in der Leiste steht immer das Nützlichste:**

| Situation | Anzeige |
|---|---|
| Nichts gemerkt | Neuster Beitrag, mit Marke «Neu», solange er jünger als 14 Tage ist |
| Seiten gemerkt | Die gemerkten Seiten als direkte Links (mobil die erste, die übrigen unter «Mehr») |

Wer eine Seite gemerkt hat, ist also mit einem Klick dort. Rechts öffnet «Neues & Beliebtes» (mobil
«Mehr») die drei Bereiche, am Desktop nebeneinander, mobil als Reiter. Schliessen mit demselben Knopf,
mit Esc oder mit einem Klick daneben.

**Nachteil:** Zugeklappte Listen werden seltener angeklickt als offene. Der sichtbare neuste Beitrag
fängt das teilweise auf. Ob es reicht, zeigt die Klickmessung nach einigen Wochen.

**Weiteres Sparpotenzial, unabhängig vom Modul:** Die vier Bilder unter dem Einleitungstext stehen
mobil untereinander und belegen 990 px. Zwei statt vier Bilder würden rund die Hälfte sparen.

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

1. `cron/check_placements.php` liest Titel, Datum und Link aller Beiträge von der Website.
2. Am Ende desselben Laufs schreibt `StartseiteFeed` daraus eine Datei mit «Neueste» und «Oft
   gelesen», dazu den Katalog für «Meine Seiten»: alle Seiten aus dem Menü (meistbesuchte zuoberst)
   und alle gefundenen Beiträge. Findet der Lauf nichts, bleibt die alte Datei stehen. Nach 7 Tagen ohne neue Datei blendet sich die Leiste aus.
3. `startseite.php` liest nur diese Datei. Es gibt **keine Datenbankabfrage pro Besuch**. Fällt die
   Datenbank aus, zeigt das Modul den letzten Stand.

Der Cron lief bisher täglich um 04:20. Ein neuer Beitrag erschiene also erst am nächsten Tag, darum
neu stündlich. Das sind je Lauf rund 25 Abrufe mit Pausen dazwischen, gemessen gut 20 Sekunden.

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

Umgesetzt in `BeitragStats::visitorDays()`.

### Redaktionelle Kontrolle
`config['startseite']['ausblenden']` nimmt einzelne Beiträge aus dem Modul, zum Beispiel
`['ND1000043']`. Anzahl, Zeitfenster und Schwelle stehen ebenfalls in der Config.

## Meine Seiten

**Merken** geht auf zwei Wegen:
- Knopf «☆ Merken» im bestehenden Social Widget, neben «Gefällt mir» und «Teilen»
- «Anpassen» im Modul selbst: Auswahl aus allen Seiten, meistbesuchte zuoberst. Beiträge stehen dort
  nur, wenn sie schon gemerkt sind, sonst würde die Liste zu lang.

Der Knopf im Widget erscheint nur auf Seiten, die im Katalog stehen. Auf der Startseite, im Impressum
und auf geschützten Seiten fehlt er.

Der zweite Weg ist nötig, weil das Widget ganz unten im Footer steht und dort leicht übersehen wird.

**Anzeige:** ganz vorne in der Leiste, höchstens 5 Einträge. Was am Desktop nicht in die Zeile passt,
steht im geöffneten Bereich. Wer nichts gemerkt hat, sieht dort den Knopf «Seite merken».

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
| **Manipulierte Rangliste.** Wenige Aufrufe genügen für die Top 3. | Derselbe Beitrag zählt je IP höchstens 10-mal pro Tag (`ViewThrottle`). Kein Limit über alle Seiten, weil sich im Mobilfunk und im Clubhaus-WLAN viele Leute eine IP teilen. Dazu Host-Filter und Mindestschwelle. Ganz verhindern lässt es sich nicht. Im schlimmsten Fall steht ein echter eigener Beitrag zu weit oben. |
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

Das globale `X-Frame-Options: DENY` in `.htaccess` ist für `startseite.php` und `widget.php`
aufgehoben, dort regelt `frame-ancestors` die Einbettung.

### Im Social Widget behoben

`widget.php` bedient die Merkliste, darum gelten dort seit Etappe 2 dieselben Anforderungen:

- `frame-ancestors` statt `X-Frame-Options: ALLOWALL`. Das war kein gültiger Wert, jede Website konnte
  das Widget einbetten.
- CSP ohne `'unsafe-inline'`: Script und Styles in `assets/widget.js` und `assets/widget.css`, keine
  `onclick`-Attribute, kein `innerHTML`.
- Die Seiten-URL steht escaped in einem `data-`Attribut statt im Script.

## Datenschutz

Die Merkliste ist ein Komfort, den die Person selbst auslöst, und bleibt auf ihrem Gerät. Das
spricht gegen ein Cookie-Banner. Art. 45c FMG verlangt aber Information über Zweck und
Ablehnungsmöglichkeit, wenn auf fremden Geräten Daten gespeichert werden. Das ist eine Einschätzung,
keine Rechtsberatung. Massgebend ist der
[Leitfaden des EDÖB](https://www.edoeb.admin.ch/dam/en/sd-web/brLL9rM3ny9d/Leitfaden%20des%20ED%C3%96B%20betreffend%20Datenbearbeitungen%20mittels%20Cookies%20und%20%C3%A4hnlichen%20Technologien%20V.%201.1%20vom%2006.10.2025_EN.pdf).

Die Datenschutzerklärung beschreibt seit dem 1. Januar 2027 die Besucherstatistik, «Gefällt mir» und die
Merkliste (Abschnitt 3). Der Text zur Merkliste:

> **Meine Seiten.** Wenn Sie sich Seiten merken, speichern wir diese Auswahl ausschliesslich in Ihrem
> Browser (Local Storage). Sie wird nicht an uns übermittelt und dient nur dazu, Ihnen die Seiten auf
> der Startseite anzuzeigen. Sie können die Einträge jederzeit auf der Startseite unter «Anpassen»
> oder in den Browsereinstellungen löschen.

## Code für Clubdesk

HTML-Block als **letzter Block im Kopfbild-Abschnitt der Startseite**:

```html
<style>
  #zs-start { border: 0; width: 100%; height: 50px; display: block; }
  @supports selector(:has(*)) {
    .cd-header:not(.cd-area-editable) .cd-section:has(#zs-start) { overflow: visible; z-index: 20; }
    .cd-header:not(.cd-area-editable) :is(.cd-row, .cd-col, .cd-block, .cd-block-content):has(#zs-start) {
      position: static; overflow: visible;
    }
    .cd-header:not(.cd-area-editable) :is(.cd-block, .cd-block-content):has(#zs-start) {
      height: 0; min-height: 0; padding: 0; margin: 0;
    }
    .cd-header:not(.cd-area-editable) #zs-start { position: absolute; left: 0; top: calc(100% - 50px); }
  }
</style>
<iframe id="zs-start" src="https://stats.zurich-sailing.ch/startseite.php"
        title="Neueste und oft gelesene Beiträge"
        sandbox="allow-scripts allow-same-origin allow-top-navigation-by-user-activation allow-popups allow-popups-to-escape-sandbox"></iframe>
<script>
(function () {
  var ORIGIN = 'https://stats.zurich-sailing.ch';
  var f = document.getElementById('zs-start');
  window.addEventListener('message', function (e) {
    if (e.origin !== ORIGIN || e.source !== f.contentWindow) return;
    if (!e.data || e.data.source !== 'zs-startseite') return;
    f.style.height = Math.max(0, Math.min(700, Number(e.data.height) || 0)) + 'px';
  });
  // Klick neben dem Modul schliesst es
  document.addEventListener('click', function () {
    f.contentWindow.postMessage({ source: 'zs-startseite-host', action: 'close' }, ORIGIN);
  });
})();
</script>
```

- **Rückfall:** Kennt ein älterer Browser `:has()` nicht oder ändert Clubdesk die Klassennamen, steht
  die Leiste als normale Zeile im Kopfbild. Die Seite wird dann 70 px länger (gemessen), und das
  Öffnen schiebt den Inhalt nach unten.
- Der CSS-Teil wirkt nur auf den Abschnitt mit dem Modul, weil alles an `#zs-start` hängt.
- **Höhe 0 nur für den Block, nie für `.cd-row` oder `.cd-col`.** Clubdesk legt den Block in dieselbe
  Zeile wie Logo und Text «Regionalverband …». Mit Höhe 0 auf der Zeile verschwinden beide.
- **`:not(.cd-area-editable)` nimmt den Clubdesk-Editor aus.** Dort steht der Block als normale Zeile.
  Sonst läge seine Werkzeugleiste unter dem Website-Menü und wäre nicht anklickbar.
- Im Editor bleibt die Leiste leer, weil `app.clubdesk.com` nicht in `frame-ancestors` steht.
  Das Ergebnis ist nur auf der Website selbst sichtbar.
- `allow-same-origin` ist für die Merkliste nötig. Unbedenklich, weil das Modul auf einer anderen
  Domain liegt als die Website.
- Die Links im Modul brauchen `target="_top"`.
- Für «Meine Seiten» muss dieser Code nicht geändert werden.
- In Clubdesk geprüft am 1. Januar 2027: Der Kopfbild-Abschnitt nimmt den Block «Externer Inhalt» an.
  `style`, `sandbox` und Script bleiben beim Speichern erhalten.

## Kopfbereich der Startseite

Seit 1. Januar 2027: Logo (360 px, mobil 300 px Bildbreite inkl. transparentem Rand), Titel und Tagline
stehen linksbündig im Kopfbild. Es ist noch 388 px hoch (vorher 540 px bei 1440 px Breite), mobil 364 px
(vorher 506 px bei 390 px).

Die Texte stehen in normalen Clubdesk-Blöcken: Logo, «Überschrift 2» und Absatz in `block_1002180`,
die Einleitung in `block_1002307`. Die Gestaltung hängt im selben HTML-Block wie die Leiste, direkt nach
deren Code. Sie ist an diese Block-IDs gebunden: Wird ein Block gelöscht und neu angelegt, muss die ID
im Code angepasst werden. Im Editor gilt sie nicht (`:not(.cd-area-editable)`), dort sieht der
Kopfbereich darum höher und zentriert aus.

```html
<style>
  /* Kopfbereich: Logo, Titel und Tagline linksbündig. Gilt nicht im Clubdesk-Editor. */
  .cd-header:not(.cd-area-editable) #section_1000804 { min-height: 0 !important; padding-top: 0; }
  .cd-header:not(.cd-area-editable) #section_1000804 .cd-backgroundPane { background-position: 50% 42%; }
  .cd-header:not(.cd-area-editable) #section_1000804 .cd-backgroundPane::after {
    content: ''; position: absolute; inset: 0;
    background: linear-gradient(90deg, rgba(13,67,94,.8), rgba(13,67,94,.55) 50%, rgba(13,67,94,.1) 90%);
  }
  .cd-header:not(.cd-area-editable) #block_1002437 { display: none; }
  .cd-header:not(.cd-area-editable) #block_1002180_content { padding: 28px 10px 40px; }
  .cd-header:not(.cd-area-editable) #block_1002180 h5 { margin: 0; line-height: 0; text-align: left !important; }
  .cd-header:not(.cd-area-editable) #block_1002180 img { width: 360px; max-width: none; height: auto; margin-left: -84px; }
  .cd-header:not(.cd-area-editable) #block_1002180 h2 { margin: 44px 0 0; font: 700 44px/1.15 Roboto, sans-serif; text-wrap: balance; }
  .cd-header:not(.cd-area-editable) #block_1002180 p { margin: 12px 0 0; font-size: 18px; line-height: 1.5; text-wrap: balance; }
  .cd-content:not(.cd-area-editable) #section_1000805 { padding-top: 20px; }
  .cd-content:not(.cd-area-editable) #block_1002307 p { max-width: 820px; }
  .cd-content:not(.cd-area-editable) #block_1002307 p:first-child { font-size: 20px; line-height: 1.55; }
  .cd-content:not(.cd-area-editable) #block_1002307 p a {
    display: inline-block; margin: 6px 4px 0 0; padding: 9px 20px;
    border: 1.5px solid #155B87; border-radius: 50px; color: #155B87; text-decoration: none;
  }
  .cd-content:not(.cd-area-editable) #block_1002307 p a:hover { background: #155B87; color: #fff; }
  @media (max-width: 767px) {
    .cd-header:not(.cd-area-editable) #section_1000804 .cd-backgroundPane::after {
      background: linear-gradient(180deg, rgba(13,67,94,.5) 40%, rgba(13,67,94,.8) 85%);
    }
    .cd-header:not(.cd-area-editable) #block_1002180_content { padding: 24px 10px 24px; }
    .cd-header:not(.cd-area-editable) #block_1002180 img { width: 300px; margin-left: -70px; }
    .cd-header:not(.cd-area-editable) #block_1002180 h2 { margin-top: 26px; font-size: clamp(26px, 8vw, 32px); }
    .cd-header:not(.cd-area-editable) #block_1002180 p { margin-top: 10px; font-size: 15px; }
    .cd-content:not(.cd-area-editable) #section_1000805 { padding-top: 0; padding-bottom: 30px; }
    .cd-content:not(.cd-area-editable) #block_1002307 p:first-child { font-size: 18px; }
    .cd-content:not(.cd-area-editable) #block_1002307 p a { margin-right: 0; padding: 8px 12px; font-size: 14px; }
  }
  /* Kleines Logo im Menü erst zeigen, wenn das grosse aus dem Bild ist */
  .zs-logo-im-bild .cd-club-logo-and-name { visibility: hidden; }
</style>
<script>
(function () {
  var logo = document.querySelector('.cd-header:not(.cd-area-editable) #block_1002180 img');
  if (!logo || !window.IntersectionObserver) return;
  new IntersectionObserver(function (e) {
    document.documentElement.classList.toggle('zs-logo-im-bild', e[e.length - 1].isIntersecting);
  }, { rootMargin: '-80px 0px 0px 0px' }).observe(logo);
})();
</script>
```

## Umsetzung

**Etappe 1 – Neueste und Oft gelesen** (umgesetzt)

| Datei | Zweck |
|---|---|
| `src/StartseiteFeed.php` | Auswahl, Standardwerte, Datei schreiben und lesen |
| `src/PlacementMonitor.php` | `extractTiles()` liefert zusätzlich den geprüften Link |
| `src/BeitragStats.php` | `visitorDays()`: Rangliste für «Oft gelesen» |
| `src/ViewThrottle.php`, `public/collect.php` | Zähl-Limit je IP und Beitrag |
| `cron/check_placements.php` | schreibt am Ende `var/startseite.json` |
| `public/startseite.php`, `assets/startseite.css`, `assets/startseite.js` | Darstellung |
| `setup/migrate_view_throttle.sql` | neue Tabelle für das Zähl-Limit |

Inbetriebnahme, in dieser Reihenfolge:

1. Auf `main` mergen, GitHub Actions deployt.
2. In phpMyAdmin `setup/migrate_view_throttle.sql` importieren. Ohne die Tabelle läuft alles, aber
   ohne Zähl-Limit.
3. Cron von `check_placements.php` auf stündlich stellen (Minute 20, alles andere `*`) und einmal von
   Hand starten: `php -f …/cron/check_placements.php -- -v`
4. `https://stats.zurich-sailing.ch/startseite.php` direkt aufrufen: die Leiste muss erscheinen.
5. Den Code oben in Clubdesk einfügen.

`config.php` braucht keine Änderung. Einbetten dürfen die Domains aus `allowed_origins`. Abweichungen
von den Standardwerten gehören in den optionalen Block `startseite`, siehe `config.sample.php`.

**Etappe 2 – Meine Seiten** (umgesetzt, eingeschaltet)

| Datei | Änderung |
|---|---|
| `public/widget.php`, `assets/widget.css`, `assets/widget.js` | Sicherheitspunkte oben, Knopf «Merken» |
| `assets/merkliste.js` | Lesen und Schreiben, gemeinsam für Widget und Modul |
| `public/startseite.php`, `assets/startseite.css`, `assets/startseite.js` | Bereich «Meine Seiten», Auswahl «Anpassen» |
| `src/PlacementMonitor.php` | `menuPages()`: Seitentitel aus dem Menü der Website |
| `src/BeitragStats.php` | `visitorDays(…, seiten: true)`: Reihenfolge der Seiten |
| `src/StartseiteFeed.php`, `cron/check_placements.php` | `catalog()`: Katalog in `var/startseite.json` |

Inbetriebnahme, in dieser Reihenfolge:

1. Auf `main` mergen, GitHub Actions deployt. Sichtbar ändert sich nichts, das Widget ist ab dann aber
   abgesichert: **nur noch die Domains aus `allowed_origins` können es einbetten**, im
   Clubdesk-Editor bleibt es deshalb leer.
2. Einen Cron-Lauf abwarten (stündlich), er schreibt den Katalog.
3. Datenschutzerklärung in Clubdesk ergänzen (Text oben, erledigt am 1. Januar 2027).
4. In `config.php` auf Cyon `'startseite' => ['merkliste' => true]` setzen.

Zum Ausschalten genügt `false`. Gemerkte Seiten bleiben dabei im Browser der Besucher gespeichert.

Lokal geprüft am 1. Januar 2027 (Chromium, 390 bis 1200 px, Cron gegen die echte Website): merken,
anpassen, Limit von 5, beschädigter und manipulierter Speicher, Tastatur, fremde Einbettung blockiert.
Offen: Safari, Firefox, Edge und echte Handys.

**Abnahme**
- Titel mit HTML über `collect.php` einschleusen: erscheint nicht im Modul
- Alle Links im Modul liefern 200
- Einbettung auf einer fremden Domain: blockiert
- Datenbank gestoppt: Modul zeigt den letzten Stand
- Merken auf einer Unterseite, Anzeige auf der Startseite: Safari (iPhone, Mac), Chrome, Edge, Firefox
- Bedienung mit Tastatur (Öffnen, Esc, Reihenfolge), Ansicht bei 390 px
- Seitenhöhe mit und ohne Leiste gleich, auch geöffnet

**Erfolg messen:** Aufrufe mit Herkunft `https://stats.zurich-sailing.ch/` sind Klicks aus dem Modul,
ohne zusätzliches Tracking. Das Dashboard zählt sie heute unter «Interne Navigation».

## Offene Entscheide

| Frage | Vorschlag |
|---|---|
| Leiste im Kopfbild oder zweispaltig neben dem Text? | Leiste, weil sie keinen Platz braucht |
| Top 3 oder Top 5? | Top 3, damit der geöffnete Bereich mobil auf einen Bildschirm passt. In der Config umstellbar. |
| News-Block weiter unten behalten? | Ja, er zeigt Anrisstexte und führt zum Archiv |
| Vorschaubilder? | Zuerst ohne. Die News-Kacheln haben heute auch keine. |
