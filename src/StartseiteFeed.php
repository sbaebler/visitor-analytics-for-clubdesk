<?php
declare(strict_types=1);

require_once __DIR__ . '/BeitragStats.php';

/**
 * StartseiteFeed – wählt die Beiträge für die Leiste auf der Startseite aus.
 *
 * Titel und Links stammen AUSSCHLIESSLICH aus dem Abruf der Website
 * (PlacementMonitor::extractTiles), nie aus pageviews: collect.php nimmt Titel
 * ungeprüft von aussen an, und pageviews kann Aufrufe geschützter Seiten
 * enthalten. Die Statistik liefert nur die Reihenfolge bereits bekannter Beiträge.
 *
 * Geschrieben von cron/check_placements.php, gelesen von public/startseite.php.
 * Dazwischen liegt eine Datei – kein Datenbankzugriff pro Besuch.
 *
 * Spec: docs/startseite-modul.md
 */
final class StartseiteFeed
{
    public const DEFAULTS = [
        'enabled'        => true,
        'anzahl'         => 3,    // Beiträge je Liste
        'fenster_tage'   => 90,   // Zeitfenster für "Oft gelesen"
        'min_besuchertage'  => 10,   // darunter gilt ein Beitrag nicht als oft gelesen
        'neu_tage'       => 14,   // so lange trägt ein Beitrag die Marke "Neu"
        'ausblenden'     => [],   // Clubdesk-Schlüssel, z. B. ['ND1000043']
        // «Meine Seiten» und «Merken» im Widget. Erst einschalten, wenn die
        // Datenschutzerklärung die Merkliste erwähnt.
        'merkliste'      => false,
    ];

    /** Älter heisst: der Cron läuft nicht mehr. Dann lieber nichts als tote Links. */
    public const MAX_AGE_DAYS = 7;

    private const FILE = __DIR__ . '/../var/startseite.json';

    /** @return array<string,mixed> Einstellungen inkl. Standardwerten */
    public static function settings(array $config): array
    {
        return array_merge(self::DEFAULTS, $config['startseite'] ?? []);
    }

    /**
     * Origins der eigenen Website aus allowed_origins. Nur saubere https-Origins:
     * die Werte landen in einem CSP-Header.
     *
     * @return list<string>
     */
    public static function siteOrigins(array $config): array
    {
        return array_values(array_filter(
            $config['allowed_origins'] ?? [],
            static fn($o): bool => is_string($o) && preg_match('#^https://[a-z0-9.-]+$#i', $o) === 1
        ));
    }

    // -------------------------------------------------------------------------
    // Auswahl
    // -------------------------------------------------------------------------

    /**
     * Kacheln eines Cron-Laufs zu einem Eintrag je Beitrag zusammenführen.
     * Der direkte Link gewinnt gegen den Umweg über eine Vollliste (c=NL,ND…).
     *
     * @param  list<array<string,mixed>> $tiles
     * @return array<string,array{titel:string,link:string,datum:string}> c_key => Beitrag
     */
    public static function collect(array $tiles): array
    {
        $out = [];
        foreach ($tiles as $t) {
            // Nur News mit Datum: Termine (ED) enthalten auch Vorstandssitzungen
            if (BeitragStats::typeOf($t['c_key']) !== 'ND') continue;
            if ($t['title'] === null || $t['link'] === null || $t['published_at'] === null) continue;

            $known = $out[$t['c_key']] ?? null;
            if ($known !== null && (!self::isListLink($known['link']) || self::isListLink($t['link']))) continue;

            $out[$t['c_key']] = [
                'titel' => $t['title'],
                'link'  => $t['link'],
                'datum' => $t['published_at'],
            ];
        }
        return $out;
    }

    /**
     * @param array<string,array{titel:string,link:string,datum:string}> $items
     * @param array<string,int> $recent  url => Besuchertage im Zeitfenster
     * @param array<string,int> $allTime url => Besuchertage insgesamt (füllt auf)
     * @param array<string,mixed> $settings
     * @return array{neu: list<array>, beliebt: list<array>}
     */
    public static function select(array $items, array $recent, array $allTime, array $settings, string $today): array
    {
        $items = self::visible($items, $settings, $today);

        $max  = (int) $settings['anzahl'];
        $neu  = array_slice($items, 0, $max, true);
        $rest = array_diff_key($items, $neu);

        $beliebt = [];
        foreach ([$recent, $allTime] as $ranking) {
            $counts = [];
            foreach (array_keys($rest) as $key) {
                $n = $ranking['/beitrag/' . $key] ?? 0;
                if ($n >= $settings['min_besuchertage']) $counts[$key] = $n;
            }
            arsort($counts);   // stabil: bei Gleichstand bleibt der jüngere vorn
            foreach (array_keys($counts) as $key) {
                if (count($beliebt) >= $max) break 2;
                $beliebt[$key] ??= $rest[$key];
            }
        }

        return ['neu' => array_values($neu), 'beliebt' => array_values($beliebt)];
    }

    /**
     * Alles, was sich merken lässt: Seiten aus dem Menü (meistbesuchte zuoberst),
     * danach die Beiträge. Der Schlüssel ist die normalisierte URL – derselbe Wert,
     * den widget.php für seine Seite berechnet.
     *
     * @param  array<string,string> $pages Pfad => Titel (PlacementMonitor::menuPages)
     * @param  array<string,array{titel:string,link:string,datum:string}> $items
     * @param  array<string,int> $visits url => Besuchertage der Seiten
     * @return list<array{key:string,titel:string,link:string}>
     */
    public static function catalog(array $pages, array $items, array $visits, array $settings, string $today): array
    {
        // stabil: bei Gleichstand bleibt die Reihenfolge des Menüs
        uksort($pages, static fn(string $a, string $b): int => ($visits[$b] ?? 0) <=> ($visits[$a] ?? 0));

        $out = [];
        foreach ($pages as $path => $titel) {
            $out[] = ['key' => $path, 'titel' => $titel, 'link' => $path];
        }
        foreach (self::visible($items, $settings, $today) as $c => $i) {
            $out[] = ['key' => '/beitrag/' . $c, 'titel' => $i['titel'], 'link' => $i['link']];
        }
        return $out;
    }

    /** Ohne ausgeblendete und künftige Beiträge, jüngste zuerst. */
    private static function visible(array $items, array $settings, string $today): array
    {
        $items = array_diff_key($items, array_flip($settings['ausblenden']));
        $items = array_filter($items, static fn(array $i): bool => $i['datum'] <= $today);

        // Am selben Tag der höhere Schlüssel (später erfasst)
        uksort($items, static fn(string $a, string $b): int =>
            [$items[$b]['datum'], strlen($b), $b] <=> [$items[$a]['datum'], strlen($a), $a]);
        return $items;
    }

    // -------------------------------------------------------------------------
    // Datei
    // -------------------------------------------------------------------------

    /** Atomar schreiben: ein Besuch sieht nie eine halbe Datei. */
    public static function write(array $feed, string $file = self::FILE): void
    {
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException("Verzeichnis {$dir} kann nicht angelegt werden.");
        }
        $json = json_encode($feed + ['stand' => time()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $tmp  = $file . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $json) !== strlen($json) || !@rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException("Feed {$file} kann nicht geschrieben werden.");
        }
    }

    /** @return array{neu: list<array>, beliebt: list<array>, katalog: list<array>}|null null = nichts anzeigen */
    public static function read(string $file = self::FILE): ?array
    {
        $feed = json_decode((string) @file_get_contents($file), true);
        if (!is_array($feed) || empty($feed['neu'])) return null;
        if (($feed['stand'] ?? 0) < time() - self::MAX_AGE_DAYS * 86400) return null;
        return ['neu' => $feed['neu'], 'beliebt' => $feed['beliebt'] ?? [], 'katalog' => $feed['katalog'] ?? []];
    }

    private static function isListLink(string $link): bool
    {
        return preg_match('/[?&]c=[^&]*(?:,|%2C)/i', $link) === 1;
    }
}
