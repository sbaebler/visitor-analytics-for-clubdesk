<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/BeitragStats.php';

// CSP erlaubt Chart.js von jsdelivr
header("Content-Security-Policy: default-src 'none'; script-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'none'; font-src 'none'; frame-src 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

Auth::requireAuth();

// --- Zeitraum auswählen ---
$range = $_GET['range'] ?? '30d';
$validRanges = ['today', '7d', '30d', 'month', 'lastmonth'];
if (!in_array($range, $validRanges, true)) $range = '30d';

$view = $_GET['view'] ?? 'real';
if (!in_array($view, ['real', 'cms'], true)) $view = 'real';
$isCmsFilter = ($view === 'cms') ? 1 : 0;

// Optionaler Seitenfilter: einzelne Seite (exact) oder ganzer Bereich inkl. Unterseiten (branch)
$urlFilter = trim((string) ($_GET['url'] ?? ''));
$urlScope  = $_GET['scope'] ?? 'exact';
if (!in_array($urlScope, ['exact', 'branch'], true)) $urlScope = 'exact';

$tz = new DateTimeZone('Europe/Zurich');
$now = new DateTimeImmutable('now', $tz);

switch ($range) {
    case 'today':
        $start = $now->setTime(0, 0, 0);
        $end   = $now->setTime(23, 59, 59);
        $label = 'Heute';
        break;
    case '7d':
        $start = $now->modify('-6 days')->setTime(0, 0, 0);
        $end   = $now->setTime(23, 59, 59);
        $label = 'Letzte 7 Tage';
        break;
    case 'month':
        $start = $now->modify('first day of this month')->setTime(0, 0, 0);
        $end   = $now->setTime(23, 59, 59);
        $label = 'Dieser Monat';
        break;
    case 'lastmonth':
        $start = $now->modify('first day of last month')->setTime(0, 0, 0);
        $end   = $now->modify('last day of last month')->setTime(23, 59, 59);
        $label = 'Letzter Monat';
        break;
    default: // 30d
        $start = $now->modify('-29 days')->setTime(0, 0, 0);
        $end   = $now->setTime(23, 59, 59);
        $label = 'Letzte 30 Tage';
}

$startStr = $start->format('Y-m-d H:i:s');
$endStr   = $end->format('Y-m-d H:i:s');

// --- Queries ---
$pdo    = Database::get();
$config = require __DIR__ . '/../config/config.php';
$selfDomain = $config['self_domain'] ?? '';

function q(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function qVal(PDO $pdo, string $sql, array $params = []): mixed
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

$p = [':s' => $startStr, ':e' => $endStr];

// Graceful Degradation: Filter nur anwenden wenn Spalte existiert
$hasCmsCol = (bool) $pdo->query("SHOW COLUMNS FROM pageviews LIKE 'is_cms'")->fetch();
$cmsCondition = $hasCmsCol ? ' AND is_cms = :cms' : '';
if ($hasCmsCol) $p[':cms'] = $isCmsFilter;

// Generische Titel, die eine Seite/einen Beitrag nicht eindeutig benennen (Overlay noch
// nicht geladen, Fehler-/Login-Seiten). Werden bei der Titel-Auswahl übersprungen, damit
// z. B. Beiträge unter /beitrag/… ihren echten Artikel-Titel statt "Willkommen" zeigen.
$genericTitles    = BeitragStats::GENERIC_TITLES;
$genericTitlesSql = implode(',', array_map(fn($t) => $pdo->quote($t), $genericTitles));

// Seitenfilter: $urlFilter ist ein Pfad (z. B. /segelsport/breitensport/zlc).
// Vergleich auf den reinen Pfad: Domain (CMS-/Event-URLs) und Query-String entfernen –
// so matchen Besucher- und CMS-Zeilen konsistent (siehe docs/url-normalization.md).
// scope=branch: ganzer Bereich inkl. Unterseiten (Pfad selbst ODER Pfad gefolgt von '/').
// (gebundene Parameter → keine Injection-Gefahr)
$pathExpr    = "SUBSTRING_INDEX(REGEXP_REPLACE(url, '^https?://[^/]+', ''), '?', 1)";
$eventParams = [':s' => $startStr, ':e' => $endStr];
$urlCondition = $eventUrlCondition = '';
if ($urlFilter !== '') {
    if ($urlScope === 'branch') {
        $urlCondition = " AND ({$pathExpr} = :url OR {$pathExpr} LIKE :urlpre)";
        $p[':url'] = $eventParams[':url'] = $urlFilter;
        $p[':urlpre'] = $eventParams[':urlpre'] = $urlFilter . '/%';
    } else {
        $urlCondition = " AND {$pathExpr} = :url";
        $p[':url'] = $eventParams[':url'] = $urlFilter;
    }
    $eventUrlCondition = $urlCondition;
}

$totalPageviews   = (int) qVal($pdo, "SELECT COUNT(*) FROM pageviews WHERE created_at BETWEEN :s AND :e{$cmsCondition}{$urlCondition}", $p);
$uniqueVisitors   = (int) qVal($pdo, "SELECT COUNT(DISTINCT fingerprint) FROM pageviews WHERE created_at BETWEEN :s AND :e{$cmsCondition}{$urlCondition}", $p);
$avgDuration      = (float) qVal($pdo, "SELECT AVG(duration) FROM pageviews WHERE created_at BETWEEN :s AND :e AND duration > 0 AND duration < 3600{$cmsCondition}{$urlCondition}", $p);
$outboundClicks   = $view === 'cms' ? 0 : (int) qVal($pdo, "SELECT COUNT(*) FROM events WHERE created_at BETWEEN :s AND :e AND event_type = 'outbound_link'{$eventUrlCondition}", $eventParams);

// Tägliche Übersicht für Chart
$dailyRows = q($pdo,
    "SELECT DATE(created_at) as d, COUNT(*) as pv, COUNT(DISTINCT fingerprint) as uv
     FROM pageviews WHERE created_at BETWEEN :s AND :e{$cmsCondition}{$urlCondition}
     GROUP BY DATE(created_at) ORDER BY d ASC", $p);

// Alle Seiten (nach Pfad gruppiert – Query-String-Varianten zusammenfassen).
// Eine Query bedient beide Ansichten: Top-Liste und Sitemap-Baum.
$allPages = q($pdo,
    "SELECT SUBSTRING_INDEX(url, '?', 1) AS url,
            COALESCE(
                MAX(CASE WHEN page_title <> '' AND page_title NOT IN ($genericTitlesSql)
                         THEN page_title END),
                MAX(page_title)
            ) AS page_title,
            COUNT(*) as views, COUNT(DISTINCT fingerprint) as visitors
     FROM pageviews WHERE created_at BETWEEN :s AND :e{$cmsCondition}{$urlCondition}
     GROUP BY SUBSTRING_INDEX(url, '?', 1)", $p);

// Häufigste Seiten: Top 15 nach Aufrufen
$topPages = $allPages;
usort($topPages, fn($a, $b) => (int)$b['views'] <=> (int)$a['views']);
$topPages = array_slice($topPages, 0, 15);

// Sitemap: hierarchischer Baum aus den Pfaden (alle Seiten)
$pageTree = buildPageTree($allPages);

// Beiträge: Clubdesk-Detail-Objekte (Pfad /beitrag/<c>) separat ausgewertet.
// Entstehen aus $allPages (query-lose synthetische Pfade), daher keine eigene DB-Query nötig.
// Der Grossbuchstaben-Test schliesst – identisch zu BeitragStats – die Altzeilen aus
// setup/migrate_beitrag.sql aus ('/beitrag/b<block>'): zusammengefallene News-Blöcke,
// keine echten Beiträge. Sonst zeigt diese Karte etwas anderes als /beitraege.php.
$topBeitraege = array_values(array_filter(
    $allPages,
    fn($r) => preg_match('#^/beitrag/[A-Z]#', $r['url']) === 1
));
usort($topBeitraege, fn($a, $b) => (int)$b['views'] <=> (int)$a['views']);
$topBeitraege = array_slice($topBeitraege, 0, 15);

// Top-Referrer (nur externe)
$selfFilter = $selfDomain !== '' ? 'AND referrer NOT LIKE :self' : '';
$selfParams = $selfDomain !== '' ? [':self' => '%' . $selfDomain . '%'] : [];
$topRefs = q($pdo,
    "SELECT referrer, COUNT(*) as cnt FROM pageviews
     WHERE created_at BETWEEN :s AND :e
     AND referrer != '' AND referrer IS NOT NULL
     {$selfFilter}{$cmsCondition}{$urlCondition}
     GROUP BY referrer ORDER BY cnt DESC LIMIT 10",
    $p + $selfParams);

// Geräte
$devices = q($pdo,
    "SELECT device_type, COUNT(*) as cnt FROM pageviews
     WHERE created_at BETWEEN :s AND :e{$cmsCondition}{$urlCondition}
     GROUP BY device_type ORDER BY cnt DESC", $p);

// Top Länder
$topCountries = q($pdo,
    "SELECT country, COUNT(*) as views, COUNT(DISTINCT fingerprint) as visitors
     FROM pageviews WHERE created_at BETWEEN :s AND :e AND country IS NOT NULL{$cmsCondition}{$urlCondition}
     GROUP BY country ORDER BY visitors DESC LIMIT 10", $p);

// Externe Links (nur im Besucher-View)
$outboundLinks = $view === 'cms' ? [] : q($pdo,
    "SELECT event_value, COUNT(*) as clicks FROM events
     WHERE created_at BETWEEN :s AND :e AND event_type = 'outbound_link'{$eventUrlCondition}
     GROUP BY event_value ORDER BY clicks DESC LIMIT 10", $eventParams);

// Repräsentativer Titel der gefilterten Seite (für das Filter-Banner)
$filterTitle = '';
if ($urlFilter !== '') {
    $filterTitle = cleanTitle((string) qVal($pdo,
        "SELECT page_title FROM pageviews
         WHERE SUBSTRING_INDEX(url, '?', 1) = :url AND page_title <> ''
         ORDER BY created_at DESC LIMIT 1",
        [':url' => $urlFilter]
    ));
}

// CMS-Zähler für Info-Banner (nur im Besucher-View)
$cmsCount = 0;
if ($hasCmsCol && $view === 'real') {
    $cmsParams = [':s' => $startStr, ':e' => $endStr];
    if ($urlFilter !== '') {
        $cmsParams[':url'] = $urlFilter;
        if ($urlScope === 'branch') $cmsParams[':urlpre'] = $urlFilter . '/%';
    }
    $cmsCount = (int) qVal($pdo,
        "SELECT COUNT(*) FROM pageviews WHERE created_at BETWEEN :s AND :e AND is_cms = 1{$urlCondition}",
        $cmsParams
    );
}

// --- Uptime-Monitoring (graceful degradation) ---
$hasUptimeTable  = false;
$uptimeTargets   = $config['uptime_targets'] ?? [];
$mainTargets     = array_values(array_filter($uptimeTargets, fn($t) => !($t['reference'] ?? false)));
$mainTargetNames = array_column($mainTargets, 'name');

$uptimeStatus      = [];
$uptimeStats       = [];
$uptimeErrors      = [];
$uptimeChartLabels = [];
$uptimeChartData   = [];
$uptimeCorrelation = false;

try {
    $hasUptimeTable = (bool) $pdo->query("SHOW TABLES LIKE 'uptime_checks'")->fetch();
} catch (PDOException $e) {}

if ($hasUptimeTable && !empty($uptimeTargets)) {
    // Aktueller Status je Target (letzter Eintrag pro Target)
    $statusRows = q($pdo,
        "SELECT uc.target_name, uc.success, uc.http_status, uc.response_time_ms,
                uc.check_time, uc.error_type, uc.error_message
         FROM uptime_checks uc
         INNER JOIN (
             SELECT target_name, MAX(check_time) AS max_time
             FROM uptime_checks GROUP BY target_name
         ) latest ON uc.target_name = latest.target_name AND uc.check_time = latest.max_time"
    );
    foreach ($statusRows as $row) {
        $uptimeStatus[$row['target_name']] = $row;
    }

    if (!empty($mainTargetNames)) {
        $ph = implode(',', array_fill(0, count($mainTargetNames), '?'));

        // Uptime-Statistik (24h / 7d / 30d)
        $statsRows = q($pdo,
            "SELECT target_name,
                    SUM(CASE WHEN check_time >= NOW() - INTERVAL 1 DAY THEN 1 ELSE 0 END)                 AS total_24h,
                    SUM(CASE WHEN check_time >= NOW() - INTERVAL 1 DAY AND success = 1 THEN 1 ELSE 0 END) AS ok_24h,
                    SUM(CASE WHEN check_time >= NOW() - INTERVAL 7 DAY THEN 1 ELSE 0 END)                 AS total_7d,
                    SUM(CASE WHEN check_time >= NOW() - INTERVAL 7 DAY AND success = 1 THEN 1 ELSE 0 END) AS ok_7d,
                    COUNT(*)                                                                                AS total_30d,
                    SUM(success)                                                                            AS ok_30d
             FROM uptime_checks
             WHERE target_name IN ({$ph})
               AND check_time >= NOW() - INTERVAL 30 DAY
             GROUP BY target_name",
            $mainTargetNames
        );
        foreach ($statsRows as $row) {
            $n = $row['target_name'];
            $uptimeStats[$n]['24h'] = $row['total_24h'] > 0 ? round($row['ok_24h'] / $row['total_24h'] * 100, 1) : null;
            $uptimeStats[$n]['7d']  = $row['total_7d']  > 0 ? round($row['ok_7d']  / $row['total_7d']  * 100, 1) : null;
            $uptimeStats[$n]['30d'] = $row['total_30d'] > 0 ? round($row['ok_30d'] / $row['total_30d'] * 100, 1) : null;
        }

        // Korrelation: gleichzeitige Ausfälle mehrerer Hauptziele (letzten 30 Tage)
        if (count($mainTargetNames) >= 2) {
            $uptimeCorrelation = (bool) qVal($pdo,
                "SELECT COUNT(*) FROM (
                    SELECT check_time FROM uptime_checks
                    WHERE target_name IN ({$ph}) AND success = 0
                      AND check_time >= NOW() - INTERVAL 30 DAY
                    GROUP BY check_time HAVING COUNT(DISTINCT target_name) >= 2
                ) sub",
                $mainTargetNames
            );
        }

        // Antwortzeit-Chart: stündliche Durchschnitte, letzte 24h
        $chartRows = q($pdo,
            "SELECT target_name,
                    DATE_FORMAT(check_time, '%Y-%m-%d %H') AS hour_key,
                    DATE_FORMAT(check_time, '%H:00')        AS hour_label,
                    ROUND(AVG(response_time_ms))             AS avg_ms
             FROM uptime_checks
             WHERE target_name IN ({$ph})
               AND check_time >= NOW() - INTERVAL 24 HOUR
               AND success = 1 AND response_time_ms IS NOT NULL
             GROUP BY target_name, DATE_FORMAT(check_time, '%Y-%m-%d %H')
             ORDER BY MIN(check_time) ASC",
            $mainTargetNames
        );
        $rawChart = [];
        $hourMap  = [];
        foreach ($chartRows as $row) {
            $rawChart[$row['target_name']][$row['hour_key']] = (int)$row['avg_ms'];
            $hourMap[$row['hour_key']] = $row['hour_label'];
        }
        ksort($hourMap);
        $sortedKeys        = array_keys($hourMap);
        $uptimeChartLabels = array_values($hourMap);
        foreach ($mainTargets as $t) {
            $uptimeChartData[] = array_map(fn($k) => $rawChart[$t['name']][$k] ?? null, $sortedKeys);
        }
    }

    // Letzte 10 Fehler
    $uptimeErrors = q($pdo,
        "SELECT check_time, target_name, error_type, http_status, error_message
         FROM uptime_checks WHERE success = 0
         ORDER BY check_time DESC LIMIT 10"
    );
}

// --- Content-Änderungen (graceful degradation) ---
$hasPageChangesTable = false;
$recentPageChanges   = [];
$trackedPageCount    = 0;

try {
    $hasPageChangesTable = (bool) $pdo->query("SHOW TABLES LIKE 'page_changes'")->fetch();
} catch (PDOException $e) {}

if ($hasPageChangesTable) {
    $recentPageChanges = q($pdo,
        "SELECT url, lines_added, lines_removed, change_size, detected_at
         FROM page_changes ORDER BY detected_at DESC LIMIT 10"
    );
    $trackedPageCount = (int) qVal($pdo, "SELECT COUNT(*) FROM tracked_pages WHERE in_sitemap = 1");
}

// --- Hilfsfunktionen ---
function formatDuration(float $secs): string
{
    return BeitragStats::formatDuration($secs);
}

function shortUrl(string $url): string
{
    $path = parse_url($url, PHP_URL_PATH) ?? '/';
    $query = parse_url($url, PHP_URL_QUERY);
    $result = $path ?: '/';
    if ($query) $result .= '?' . $query;
    return $result;
}

// Sitemap-Baum aus den gruppierten Seiten aufbauen.
// Konsumenten normalisieren nicht neu (siehe docs/url-normalization.md) – hier nur
// reine Pfad-Extraktion zur Gruppierung: Query/Host weg, Trailing Slash trimmen.
// Jede Zeile zählt nur ihre eigenen Aufrufe; reine Zwischen-Verzeichnisse ohne eigenen
// Pageview entstehen als Knoten ohne Zahlen (views/visitors = null, hasOwn = false).
// Die Root-Seite '/' ist der Wurzelknoten, alle Pfade hängen als Unterknoten darunter.
function buildPageTree(array $pages): array
{
    $root = ['segment' => '/', 'path' => '/', 'title' => '', 'views' => null,
             'visitors' => null, 'hasOwn' => false, 'children' => []];

    foreach ($pages as $row) {
        $path = parse_url(shortUrl((string) $row['url']), PHP_URL_PATH) ?: '/';
        $path = '/' . trim($path, '/');                    // Trailing Slash weg, Root = '/'
        $segs = $path === '/' ? [] : explode('/', ltrim($path, '/'));

        // Ast bis zum Zielknoten durchlaufen, Zwischenknoten bei Bedarf anlegen
        $node = &$root;
        $acc  = '';
        foreach ($segs as $seg) {
            $acc .= '/' . $seg;
            if (!isset($node['children'][$acc])) {
                $node['children'][$acc] = [
                    'segment'  => $seg,
                    'path'     => $acc,
                    'title'    => '',
                    'views'    => null,
                    'visitors' => null,
                    'hasOwn'   => false,
                    'children' => [],
                ];
            }
            $node = &$node['children'][$acc];
        }

        // Eigene Kennzahlen am Zielknoten (Root, wenn $segs leer) setzen/aufsummieren
        $node['hasOwn']   = true;
        $node['title']    = $node['title'] ?: (string) ($row['page_title'] ?? '');
        $node['views']    = (int) $node['views'] + (int) $row['views'];
        $node['visitors'] = (int) $node['visitors'] + (int) $row['visitors'];
        unset($node);
    }

    sortTree($root['children']);
    return $root;
}

// Kinder rekursiv alphabetisch nach Pfad-Key sortieren
function sortTree(array &$nodes): void
{
    uksort($nodes, 'strcmp');
    foreach ($nodes as &$n) {
        if (!empty($n['children'])) sortTree($n['children']);
    }
    unset($n);
}

// Sitemap-Knoten rekursiv als Tabellenzeilen rendern.
// Eigene Seite → exakter Filter; Verzeichnis (mit Kindern) → Branch-Filter (ganzer Bereich).
function renderPageTree(array $node, int $depth, string $range, string $view): string
{
    $html = '';
    $isDir = !empty($node['children']);
    $scope = $isDir ? 'branch' : 'exact';
    $title = cleanTitle($node['title']);
    $label = $depth === 0 ? 'Startseite' : $node['segment'];

    $href = '/?range=' . $range . '&view=' . $view
          . '&url=' . urlencode($node['path']) . '&scope=' . $scope;
    $titleAttr = ($isDir ? 'Auf ganzen Bereich filtern' : 'Auf diese Seite filtern')
               . ' – ' . $node['path'];

    $views    = $node['hasOwn'] ? number_format((int) $node['views'], 0, '.', "'") : '–';
    $visitors = $node['hasOwn'] ? number_format((int) $node['visitors'], 0, '.', "'") : '–';
    $rowClass = $node['hasOwn'] ? '' : ' tree-group';

    $html .= '<tr class="tree-row' . $rowClass . '">';
    $html .= '<td><span class="tree-cell" style="--depth:' . $depth . '">';
    $html .= '<a class="page-link" href="' . htmlspecialchars($href) . '" title="'
           . htmlspecialchars($titleAttr) . '">';
    if ($title !== '' && $node['hasOwn']) {
        $html .= '<span class="url-path">' . htmlspecialchars($title) . '</span>';
        $html .= '<span class="url-title">' . htmlspecialchars($label) . '</span>';
    } else {
        $html .= '<span class="url-path">' . htmlspecialchars($label) . '</span>';
    }
    $html .= '</a></span></td>';
    $html .= '<td class="num">' . $views . '</td>';
    $html .= '<td class="num">' . $visitors . '</td>';
    $html .= '</tr>';

    foreach ($node['children'] as $child) {
        $html .= renderPageTree($child, $depth + 1, $range, $view);
    }
    return $html;
}

// Seitentitel bereinigen: "Titel – Zurich Sailing" → "Titel"
// Implementierung in BeitragStats, damit beide Seiten identisch bereinigen.
function cleanTitle(?string $title): string
{
    return BeitragStats::cleanTitle($title);
}

function countryFlag(string $code): string
{
    // ISO 3166-1 alpha-2 → Regional Indicator Symbol (Flaggen-Emoji)
    $code   = strtoupper($code);
    $offset = 0x1F1E6 - ord('A');
    $flag   = '';
    foreach (str_split($code) as $char) {
        $cp    = ord($char) + $offset;
        $flag .= mb_convert_encoding('&#' . $cp . ';', 'UTF-8', 'HTML-ENTITIES');
    }
    return $flag;
}

function uptimeLabel(array $t): string
{
    return $t['label'] ?? preg_replace('#^https?://#', '', $t['url']);
}

function shortDomain(string $url): string
{
    // parse_url() liefert false bei kaputten URLs (z. B. 'http:///x') – die Werte
    // stammen aus dem öffentlichen collect.php und dürfen die Seite nie abbrechen.
    $host = parse_url($url, PHP_URL_HOST);
    if (!is_string($host) || $host === '') $host = $url;
    return (string) preg_replace('/^www\./', '', $host);
}

// Nur http(s) verlinken: event_value kommt ungeprüft von aussen, 'javascript:'
// würde sonst im Dashboard-Kontext laufen (CSP erlaubt 'unsafe-inline').
function isWebUrl(string $url): bool
{
    return preg_match('#^https?://[^/]#i', $url) === 1;
}

// JSON für Chart
$chartLabels = array_column($dailyRows, 'd');
$chartPV     = array_column($dailyRows, 'pv');
$chartUV     = array_column($dailyRows, 'uv');

$deviceLabels = array_map(fn($r) => ucfirst($r['device_type']), $devices);
$deviceData   = array_column($devices, 'cnt');
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ZS Analytics – Dashboard</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand">
            <span class="topbar-icon">⛵</span>
            <div>
                <span class="topbar-title"><?= htmlspecialchars($config['site_name'] ?? 'Analytics') ?></span>
                <span class="topbar-sub"><?= htmlspecialchars($selfDomain) ?></span>
            </div>
        </div>
        <nav class="range-nav">
            <?php foreach (['today' => 'Heute', '7d' => '7 Tage', '30d' => '30 Tage', 'month' => 'Monat', 'lastmonth' => 'Vormonat'] as $key => $lbl): ?>
                <a href="/?range=<?= $key ?>&view=<?= $view ?>&url=<?= urlencode($urlFilter) ?>&scope=<?= $urlScope ?>" class="range-btn <?= $range === $key ? 'active' : '' ?>">
                    <?= $lbl ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <nav class="view-nav">
            <a href="/?range=<?= $range ?>&view=real&url=<?= urlencode($urlFilter) ?>&scope=<?= $urlScope ?>" class="range-btn <?= $view === 'real' ? 'active' : '' ?>" title="Echte Website-Besucher – Zugriffe durch Redakteure sind ausgeblendet">Besucher</a>
            <a href="/?range=<?= $range ?>&view=cms&url=<?= urlencode($urlFilter) ?>&scope=<?= $urlScope ?>"  class="range-btn <?= $view === 'cms'  ? 'active' : '' ?>" title="Zugriffe durch Redakteure im Clubdesk-Editor (Content-Management-System)">CMS</a>
        </nav>
        <nav class="view-nav">
            <a href="/beitraege.php" class="range-btn" title="Beiträge im Detail auswerten: Muster, Lebenszyklus, Themen">Beiträge</a>
        </nav>
        <a href="/logout.php" class="logout-btn">Abmelden</a>
    </header>

    <main class="content">

        <?php if ($urlFilter !== ''): ?>
        <!-- Aktiver Seitenfilter -->
        <div class="filter-active">
            <span class="filter-active-label"><?= $urlScope === 'branch' ? 'Gefiltert auf Bereich:' : 'Gefiltert auf Seite:' ?></span>
            <?php if ($filterTitle !== ''): ?>
                <strong><?= htmlspecialchars($filterTitle) ?></strong>
            <?php endif; ?>
            <span class="filter-active-path"><?= htmlspecialchars(shortUrl($urlFilter)) ?><?= $urlScope === 'branch' ? '/* (inkl. Unterseiten)' : '' ?></span>
            <a class="filter-active-reset" href="/?range=<?= $range ?>&view=<?= $view ?>">&times; Filter entfernen</a>
        </div>
        <?php endif; ?>

        <!-- KPI-Karten -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Seitenaufrufe</div>
                <div class="kpi-value"><?= number_format($totalPageviews, 0, '.', "'") ?></div>
                <div class="kpi-sub"><?= $label ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label"><span class="hint" title="Anzahl unterschiedlicher Besucher im Zeitraum">Unique Visitors</span></div>
                <div class="kpi-value"><?= number_format($uniqueVisitors, 0, '.', "'") ?></div>
                <div class="kpi-sub"><span class="hint" title="Besucher werden ohne Cookies anhand eines anonymen Browser-Fingerprints erkannt – datenschutzkonform, aber eine Schätzung">cookielos geschätzt</span></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Ø Verweildauer</div>
                <div class="kpi-value"><?= formatDuration($avgDuration) ?></div>
                <div class="kpi-sub">aktive Zeit</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Externe Klicks</div>
                <div class="kpi-value"><?= number_format($outboundClicks, 0, '.', "'") ?></div>
                <div class="kpi-sub">Outbound Links</div>
            </div>
        </div>

        <?php if ($cmsCount > 0): ?>
        <div class="cms-hint">
            <?= number_format($cmsCount, 0, '.', "'") ?> <span class="hint" title="Seitenaufrufe durch Redakteure im Clubdesk-Editor – in der Besucher-Ansicht ausgeblendet">CMS-Aufrufe</span> im gleichen Zeitraum –
            <a href="/?range=<?= $range ?>&view=cms&url=<?= urlencode($urlFilter) ?>&scope=<?= $urlScope ?>">anzeigen &rarr;</a>
        </div>
        <?php endif; ?>

        <!-- Verlauf-Chart -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Verlauf – <?= htmlspecialchars($label) ?></h2>
            </div>
            <div class="chart-wrap">
                <canvas id="lineChart"></canvas>
            </div>
        </div>

        <!-- Zwei Spalten -->
        <div class="two-col">
            <!-- Top Seiten / Sitemap -->
            <div class="card" id="pages-card">
                <div class="card-header card-header-tabs">
                    <h2 class="card-title">Seiten</h2>
                    <div class="card-tabs" role="tablist">
                        <button type="button" class="tab-btn active" data-tab-group="pages" data-tab-target="top">Häufigste</button>
                        <button type="button" class="tab-btn" data-tab-group="pages" data-tab-target="tree">Sitemap</button>
                    </div>
                </div>

                <!-- Ansicht: Häufigste Seiten -->
                <table class="data-table" id="pages-top">
                    <thead>
                        <tr><th>Seite</th><th>Aufrufe</th><th>Besucher</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topPages)): ?>
                            <tr><td colspan="3" class="empty">Noch keine Daten</td></tr>
                        <?php else: ?>
                            <?php foreach ($topPages as $row): ?>
                                <?php
                                    $title = cleanTitle($row['page_title']);
                                    $pageHref = '/?range=' . $range . '&view=' . $view . '&url=' . urlencode($row['url']) . '&scope=exact';
                                ?>
                                <tr>
                                    <td>
                                        <a class="page-link" href="<?= htmlspecialchars($pageHref) ?>" title="Auf diese Seite filtern – <?= htmlspecialchars($row['url']) ?>">
                                        <?php if ($title !== ''): ?>
                                            <span class="url-path"><?= htmlspecialchars($title) ?></span>
                                            <span class="url-title"><?= htmlspecialchars(shortUrl($row['url'])) ?></span>
                                        <?php else: ?>
                                            <span class="url-path"><?= htmlspecialchars(shortUrl($row['url'])) ?></span>
                                        <?php endif; ?>
                                        </a>
                                    </td>
                                    <td class="num"><?= number_format((int)$row['views'], 0, '.', "'") ?></td>
                                    <td class="num"><?= number_format((int)$row['visitors'], 0, '.', "'") ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- Ansicht: Sitemap (hierarchisch nach Pfad) -->
                <table class="data-table" id="pages-tree" hidden>
                    <thead>
                        <tr><th>Seite</th><th>Aufrufe</th><th>Besucher</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($allPages)): ?>
                            <tr><td colspan="3" class="empty">Noch keine Daten</td></tr>
                        <?php else: ?>
                            <?= renderPageTree($pageTree, 0, $range, $view) ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Top Referrer -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Externe Quellen</h2>
                </div>
                <table class="data-table">
                    <thead>
                        <tr><th>Quelle</th><th>Besuche</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topRefs)): ?>
                            <tr><td colspan="2" class="empty">Noch keine Daten</td></tr>
                        <?php else: ?>
                            <?php foreach ($topRefs as $row): ?>
                                <tr>
                                    <td>
                                        <span class="url-path" title="<?= htmlspecialchars($row['referrer']) ?>">
                                            <?= htmlspecialchars(shortDomain($row['referrer'])) ?>
                                        </span>
                                    </td>
                                    <td class="num"><?= number_format((int)$row['cnt'], 0, '.', "'") ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (!empty($topBeitraege)): ?>
        <!-- Beiträge (Clubdesk-Detail-Objekte, separat ausgewertet) -->
        <div class="card">
            <div class="card-header card-header-tabs">
                <h2 class="card-title">Beiträge</h2>
                <a class="tab-btn" href="/beitraege.php">Alle analysieren →</a>
            </div>
            <p class="card-desc">
                Meistgelesene Beiträge im gewählten Zeitraum. Für den fairen Vergleich über
                unterschiedlich alte Beiträge hinweg und für Muster nach Wochentag, Thema und
                Herkunft: <a href="/beitraege.php">Beitrags-Auswertung</a>.
            </p>
            <table class="data-table">
                <thead>
                    <tr><th>Beitrag</th><th>Aufrufe</th><th>Besucher</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($topBeitraege as $row): ?>
                        <?php
                            $title = cleanTitle($row['page_title']);
                            $pageHref = '/?range=' . $range . '&view=' . $view . '&url=' . urlencode($row['url']) . '&scope=exact';
                        ?>
                        <tr>
                            <td>
                                <a class="page-link" href="<?= htmlspecialchars($pageHref) ?>" title="Auf diesen Beitrag filtern – <?= htmlspecialchars($row['url']) ?>">
                                <?php if ($title !== ''): ?>
                                    <span class="url-path"><?= htmlspecialchars($title) ?></span>
                                    <span class="url-title"><?= htmlspecialchars(shortUrl($row['url'])) ?></span>
                                <?php else: ?>
                                    <span class="url-path"><?= htmlspecialchars(shortUrl($row['url'])) ?></span>
                                <?php endif; ?>
                                </a>
                            </td>
                            <td class="num"><?= number_format((int)$row['views'], 0, '.', "'") ?></td>
                            <td class="num"><?= number_format((int)$row['visitors'], 0, '.', "'") ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Zwei Spalten -->
        <div class="two-col">
            <!-- Geräte -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Geräte</h2>
                </div>
                <div class="device-chart-wrap">
                    <canvas id="deviceChart"></canvas>
                </div>
                <div class="device-legend">
                    <?php
                    $total = array_sum($deviceData) ?: 1;
                    $deviceColors = ['#0A2342', '#2196F3', '#64B5F6'];
                    $i = 0;
                    foreach ($devices as $row):
                        $pct = round($row['cnt'] / $total * 100);
                    ?>
                        <div class="legend-item">
                            <span class="legend-dot" style="background:<?= $deviceColors[$i % 3] ?>"></span>
                            <span><?= ucfirst(htmlspecialchars($row['device_type'])) ?></span>
                            <span class="legend-pct"><?= $pct ?>%</span>
                        </div>
                    <?php $i++; endforeach; ?>
                </div>
            </div>

            <!-- Externe Links -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Externe Links (Klicks)</h2>
                </div>
                <table class="data-table">
                    <thead>
                        <tr><th>URL</th><th>Klicks</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($outboundLinks)): ?>
                            <tr><td colspan="2" class="empty">Noch keine Daten</td></tr>
                        <?php else: ?>
                            <?php foreach ($outboundLinks as $row): ?>
                                <tr>
                                    <td>
                                        <?php if (isWebUrl((string) $row['event_value'])): ?>
                                        <a href="<?= htmlspecialchars($row['event_value']) ?>"
                                           target="_blank" rel="noopener noreferrer"
                                           class="url-path">
                                            <?= htmlspecialchars(shortDomain($row['event_value'])) ?>
                                        </a>
                                        <?php else: ?>
                                        <span class="url-path">Ungültiger Link</span>
                                        <?php endif; ?>
                                        <span class="url-title" title="<?= htmlspecialchars($row['event_value']) ?>">
                                            <?= htmlspecialchars(mb_substr(shortUrl($row['event_value']), 0, 40)) ?>
                                        </span>
                                    </td>
                                    <td class="num"><?= number_format((int)$row['clicks'], 0, '.', "'") ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (!empty($topCountries)): ?>
        <!-- Top Länder -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Herkunft der Besucher</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr><th>Land</th><th>Besucher</th><th>Aufrufe</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($topCountries as $row): ?>
                        <tr>
                            <td>
                                <span style="font-size:1.2em;margin-right:.4em"><?= countryFlag($row['country']) ?></span>
                                <?= htmlspecialchars($row['country']) ?>
                            </td>
                            <td class="num"><?= number_format((int)$row['visitors'], 0, '.', "'") ?></td>
                            <td class="num"><?= number_format((int)$row['views'], 0, '.', "'") ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if ($hasUptimeTable && !empty($uptimeTargets)): ?>
        <!-- Verfügbarkeit -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Verfügbarkeit</h2>
            </div>

            <!-- Aktueller Status -->
            <div class="uptime-status-grid">
                <?php foreach ($uptimeTargets as $t): ?>
                <?php
                    $s = $uptimeStatus[$t['name']] ?? null;
                    $timeAgo = '';
                    if ($s) {
                        $diff = $now->getTimestamp() - (new DateTimeImmutable($s['check_time'], $tz))->getTimestamp();
                        if ($diff < 120)      $timeAgo = 'vor ' . $diff . ' Sek.';
                        elseif ($diff < 3600) $timeAgo = 'vor ' . floor($diff / 60) . ' Min.';
                        else                  $timeAgo = 'vor ' . floor($diff / 3600) . ' Std.';
                    }
                ?>
                <div class="uptime-status-card">
                    <div class="uptime-target-name"><?= htmlspecialchars(uptimeLabel($t)) ?></div>
                    <?php if ($s === null): ?>
                        <div class="uptime-badge uptime-unknown">Keine Daten</div>
                    <?php elseif ($s['success']): ?>
                        <div class="uptime-badge uptime-up">Erreichbar</div>
                    <?php else: ?>
                        <div class="uptime-badge uptime-down">Gestört</div>
                    <?php endif; ?>
                    <?php if ($s): ?>
                    <div class="uptime-meta">
                        <?php if ($s['response_time_ms'] !== null): ?>
                            <?= (int)$s['response_time_ms'] ?> ms<?php if ($s['http_status']): ?> · HTTP <?= (int)$s['http_status'] ?><?php endif; ?>
                        <?php elseif ($s['error_type']): ?>
                            <?= htmlspecialchars($s['error_type']) ?>
                        <?php endif; ?>
                    </div>
                    <div class="uptime-time"><?= htmlspecialchars($timeAgo) ?></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Uptime-Statistik (nur Hauptziele) -->
            <table class="data-table">
                <thead>
                    <tr><th>Ziel</th><th>24 Std.</th><th>7 Tage</th><th>30 Tage</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($mainTargets as $t): ?>
                    <tr>
                        <td><?= htmlspecialchars(uptimeLabel($t)) ?></td>
                        <?php foreach (['24h', '7d', '30d'] as $period): ?>
                            <?php $pct = $uptimeStats[$t['name']][$period] ?? null; ?>
                            <td class="num <?= $pct === null ? '' : ($pct >= 99 ? 'uptime-ok' : ($pct >= 90 ? 'uptime-warn' : 'uptime-err')) ?>">
                                <?= $pct !== null ? number_format($pct, 1) . '%' : '–' ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($uptimeCorrelation): ?>
            <div class="uptime-correlation-hint">
                Gemeinsame Ausfälle erkannt: mehrere überwachte Ziele waren in den letzten 30 Tagen gleichzeitig nicht erreichbar.
            </div>
            <?php endif; ?>
        </div>

        <!-- Antwortzeiten-Chart -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Antwortzeiten – letzte 24 Stunden</h2>
            </div>
            <?php if (count($uptimeChartLabels) >= 2): ?>
            <div class="chart-wrap">
                <canvas id="uptimeChart"></canvas>
            </div>
            <?php else: ?>
            <p class="uptime-no-data">Noch zu wenig Daten – wird nach einigen Messungen angezeigt.</p>
            <?php endif; ?>
        </div>

        <!-- Letzte Fehler -->
        <?php if (!empty($uptimeErrors)): ?>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Letzte Fehler</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr><th>Zeitpunkt</th><th>Ziel</th><th>Fehler</th><th>HTTP</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($uptimeErrors as $err): ?>
                    <tr>
                        <td><?= htmlspecialchars($err['check_time']) ?></td>
                        <?php $errLabel = uptimeLabel(array_values(array_filter($uptimeTargets, fn($t) => $t['name'] === $err['target_name']))[0] ?? ['url' => $err['target_name']]); ?>
                        <td><?= htmlspecialchars($errLabel) ?></td>
                        <td><?= htmlspecialchars($err['error_type'] ?? $err['error_message'] ?? '–') ?></td>
                        <td class="num"><?= $err['http_status'] ? (int)$err['http_status'] : '–' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php endif; // hasUptimeTable ?>

        <?php if ($hasPageChangesTable): ?>
        <!-- Content-Änderungen -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Content-Änderungen</h2>
            </div>
            <p class="card-desc">
                <?= number_format($trackedPageCount, 0, '.', "'") ?> überwachte Seite<?= $trackedPageCount === 1 ? '' : 'n' ?> gemäss Sitemap ·
                Prüfung alle 30 Minuten (<code>cron/check_changes.php</code>)
            </p>
            <?php if (empty($recentPageChanges)): ?>
            <p class="empty">Noch keine Änderungen erkannt.</p>
            <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr><th>Zeitpunkt</th><th>Seite</th><th>Zeilen +/−</th><th>Änderungsgrösse</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recentPageChanges as $chg): ?>
                    <tr>
                        <td><?= htmlspecialchars($chg['detected_at']) ?></td>
                        <td>
                            <a href="https://<?= htmlspecialchars($config['self_domain'] ?? '') ?><?= htmlspecialchars($chg['url']) ?>" target="_blank" rel="noopener">
                                <?= htmlspecialchars($chg['url']) ?>
                            </a>
                        </td>
                        <td class="num">+<?= number_format((int)$chg['lines_added'], 0, '.', "'") ?> / −<?= number_format((int)$chg['lines_removed'], 0, '.', "'") ?></td>
                        <td class="num"><?= number_format((int)$chg['change_size'], 0, '.', "'") ?> Zeichen</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        <?php endif; // hasPageChangesTable ?>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="/assets/dashboard.js"></script>
    <script>
        ZSDash.init(
            <?= json_encode($chartLabels) ?>,
            <?= json_encode($chartPV) ?>,
            <?= json_encode($chartUV) ?>,
            <?= json_encode($deviceLabels) ?>,
            <?= json_encode($deviceData) ?>
        );
        <?php if ($hasUptimeTable && count($uptimeChartLabels) >= 2): ?>
        ZSDash.initUptime(
            <?= json_encode($uptimeChartLabels) ?>,
            <?= json_encode($uptimeChartData) ?>,
            <?= json_encode(array_map('uptimeLabel', $mainTargets)) ?>
        );
        <?php endif; ?>
    </script>
</body>
</html>
