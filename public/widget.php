<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Social.php';
require_once __DIR__ . '/../src/StartseiteFeed.php';

/**
 * Social Widget – wird via <iframe> in Clubdesk-Seiten eingebettet.
 *
 * URL: https://stats.YOUR-DOMAIN.COM/widget.php?url=PAGE_URL&lang=de
 *
 * Parameter:
 *   url   (required) vollständige URL der Clubdesk-Seite
 *   lang  (optional) de | fr | en  (Standard: de)
 *
 * Auf dieser Domain läuft auch das Admin-Dashboard, und im Browser liegt hier die
 * Merkliste. Deshalb strenge CSP ohne 'unsafe-inline' und Einbettung nur auf der
 * eigenen Website. Script und Styles: assets/widget.js, assets/widget.css.
 */

$config  = require __DIR__ . '/../config/config.php';
$baseUrl = rtrim(
    $config['social']['base_url']
        ?? ((!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '')),
    '/'
);

$pageUrl = filter_var($_GET['url'] ?? '', FILTER_VALIDATE_URL) ? $_GET['url'] : '';
$lang    = in_array($_GET['lang'] ?? 'de', ['de', 'fr', 'en'], true)
           ? ($_GET['lang'] ?? 'de')
           : 'de';

if (empty($pageUrl)) {
    http_response_code(400);
    echo '<p style="font-family:sans-serif;color:#c00;padding:8px">Fehlender URL-Parameter.</p>';
    exit;
}

// Einbettung nur auf der eigenen Website. Das globale DENY aus .htaccess entfällt hier.
$origins = StartseiteFeed::siteOrigins($config);
header_remove('X-Frame-Options');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; connect-src 'self' " . $baseUrl
    . "; base-uri 'none'; form-action 'none'; frame-ancestors " . ($origins !== [] ? implode(' ', $origins) : "'none'"));
header('X-Content-Type-Options: nosniff');

// «Merken» nur für Seiten aus dem Katalog: alles andere könnte die Leiste auf der
// Startseite nicht anzeigen.
$merkKey  = '';
$settings = StartseiteFeed::settings($config);
if ($settings['enabled'] && $settings['merkliste']) {
    [$key] = Social::normalizePageUrl($pageUrl);
    if (in_array($key, array_column(StartseiteFeed::read()['katalog'] ?? [], 'key'), true)) $merkKey = $key;
}

$labels = [
    'de' => ['views' => 'Aufrufe',  'like' => 'Gefällt mir', 'share' => 'Teilen',   'unlike' => 'Gefällt mir nicht mehr',
             'save' => 'Merken', 'saved' => 'Gemerkt', 'save_ok' => 'Gemerkt – zu finden auf der Startseite', 'unsave_ok' => 'Nicht mehr gemerkt',
             'save_full' => 'Höchstens 5 Seiten – auf der Startseite anpassen', 'error' => 'Fehler – bitte nochmals versuchen'],
    'fr' => ['views' => 'Vues',     'like' => 'J\'aime',     'share' => 'Partager', 'unlike' => 'Je n\'aime plus',
             'save' => 'Mémoriser', 'saved' => 'Mémorisé', 'save_ok' => 'Mémorisé – visible sur la page d\'accueil', 'unsave_ok' => 'Retiré de vos pages',
             'save_full' => '5 pages au maximum – modifiable sur la page d\'accueil', 'error' => 'Erreur – veuillez réessayer'],
    'en' => ['views' => 'Views',    'like' => 'Like',        'share' => 'Share',    'unlike' => 'Unlike',
             'save' => 'Save', 'saved' => 'Saved', 'save_ok' => 'Saved – find it on the home page', 'unsave_ok' => 'Removed from your pages',
             'save_full' => '5 pages at most – edit them on the home page', 'error' => 'Error – please try again'],
];
$l = $labels[$lang];

// SVG-Icons (feste Zeichenketten, keine Eingaben)
$icon = [
    'eye' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
    'heart' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
    'heartFilled' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
    'share' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>',
    'whatsapp' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path fill="#25D366" d="M.057 24l1.687-6.163a11.867 11.867 0 0 1-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 0 1 8.413 3.488 11.824 11.824 0 0 1 3.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 0 1-5.688-1.448L.057 24z"/><path fill="#fff" d="M17.507 14.307l-.009.075c-.301-.15-1.767-.867-2.04-.966-.272-.099-.47-.148-.669.15-.197.297-.767.966-.94 1.165-.173.198-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.148-.669-1.612-.916-2.207-.241-.579-.486-.5-.669-.51-.172-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/></svg>',
    'imessage' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="#1B9DF8"><path d="M12 2C6.201 2 1.5 5.925 1.5 10.766c0 2.69 1.452 5.096 3.737 6.714-.146 1.29-.66 2.847-1.62 4.085-.142.183-.01.45.219.428 2.077-.198 4.012-1.05 5.404-1.99.96.247 1.973.379 3.06.379 5.799 0 10.5-3.925 10.5-8.766C22.5 5.925 17.799 2 12 2z"/></svg>',
    'facebook' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="#1877F2"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>',
    'mail' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#4a5568" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>',
    'star' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
    'starFilled' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
];

$e     = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$asset = static fn(string $f): string => 'assets/' . $f . '?v=' . (int) @filemtime(__DIR__ . '/assets/' . $f);
$enc   = rawurlencode($pageUrl);
?>
<!DOCTYPE html>
<html lang="<?= $e($lang) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Social</title>
<link rel="stylesheet" href="<?= $e($asset('widget.css')) ?>">
<?php if ($merkKey !== ''): ?>
<script src="<?= $e($asset('merkliste.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= $e($asset('widget.js')) ?>" defer></script>
</head>
<body data-url="<?= $e($pageUrl) ?>" data-api="<?= $e($baseUrl . '/social.php') ?>" data-fehler="<?= $e($l['error']) ?>">

<div class="widget laedt" id="widget">
    <span class="stat">
        <?= $icon['eye'] ?>
        <span class="stat-value" id="view-val">–</span>
        <span><?= $e($l['views']) ?></span>
    </span>

    <span class="sep"></span>

    <button type="button" class="btn btn-like" id="btn-like" aria-pressed="false" title="<?= $e($l['like']) ?>"
            data-an="<?= $e($l['unlike']) ?>" data-aus="<?= $e($l['like']) ?>">
        <span class="icon-aus"><?= $icon['heart'] ?></span><span class="icon-an"><?= $icon['heartFilled'] ?></span>
        <span id="like-val">–</span>
        <span><?= $e($l['like']) ?></span>
    </button>

    <?php if ($merkKey !== ''): ?>
    <button type="button" class="btn btn-merken" id="btn-merken" aria-pressed="false" hidden
            data-key="<?= $e($merkKey) ?>" data-an="<?= $e($l['saved']) ?>" data-aus="<?= $e($l['save']) ?>"
            data-ok="<?= $e($l['save_ok']) ?>" data-weg="<?= $e($l['unsave_ok']) ?>" data-voll="<?= $e($l['save_full']) ?>">
        <span class="icon-aus"><?= $icon['star'] ?></span><span class="icon-an"><?= $icon['starFilled'] ?></span>
        <span id="merken-text"><?= $e($l['save']) ?></span>
    </button>
    <?php endif; ?>

    <div class="share-wrap">
        <button type="button" class="btn" id="btn-share" aria-expanded="false" aria-controls="share-menu">
            <?= $icon['share'] ?> <span><?= $e($l['share']) ?></span>
        </button>
        <div class="share-menu" id="share-menu">
            <a class="share-item" href="https://wa.me/?text=<?= $enc ?>" target="_blank" rel="noopener noreferrer">
                <span class="share-icon"><?= $icon['whatsapp'] ?></span>WhatsApp
            </a>
            <?php /* sms: braucht je Plattform ein anderes Trennzeichen → href in widget.js */ ?>
            <a class="share-item" id="share-sms" href="sms:?body=<?= $enc ?>" target="_top">
                <span class="share-icon"><?= $icon['imessage'] ?></span>iMessage
            </a>
            <a class="share-item" href="https://www.facebook.com/sharer/sharer.php?u=<?= $enc ?>" target="_blank" rel="noopener noreferrer">
                <span class="share-icon"><?= $icon['facebook'] ?></span>Facebook
            </a>
            <a class="share-item" href="mailto:?body=<?= $enc ?>" target="_top">
                <span class="share-icon"><?= $icon['mail'] ?></span>E-Mail
            </a>
        </div>
    </div>
</div>

<div class="toast" id="toast" role="status"></div>
</body>
</html>
