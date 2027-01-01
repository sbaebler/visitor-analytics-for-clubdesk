<?php
declare(strict_types=1);

/**
 * Leiste im Kopfbild der Startseite – wird via <iframe> in Clubdesk eingebettet.
 *
 * Liest nur die Datei, die cron/check_placements.php schreibt: kein
 * Datenbankzugriff, keine Parameter. Ohne brauchbare Datei bleibt die Leiste leer.
 *
 * Einbettungscode und Spec: docs/startseite-modul.md
 */

require_once __DIR__ . '/../src/StartseiteFeed.php';

$config   = require __DIR__ . '/../config/config.php';
$settings = StartseiteFeed::settings($config);
$origins  = StartseiteFeed::siteOrigins($config);
$feed     = $settings['enabled'] && $origins !== [] ? StartseiteFeed::read() : null;

// Einbettung nur auf der eigenen Website. Das globale DENY aus .htaccess entfällt hier.
header_remove('X-Frame-Options');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; base-uri 'none'; form-action 'none'; "
    . 'frame-ancestors ' . ($origins !== [] ? implode(' ', $origins) : "'none'"));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');

$siteUrl = $origins[0] ?? '';
$neuAb   = (new DateTimeImmutable('now', new DateTimeZone('Europe/Zurich')))
    ->modify('-' . (int) $settings['neu_tage'] . ' days')->format('Y-m-d');

$e     = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$datum = static fn(string $ymd): string => implode('.', array_reverse(explode('-', $ymd)));
$asset = static fn(string $f): string => 'assets/' . $f . '?v=' . (int) @filemtime(__DIR__ . '/assets/' . $f);

$listen = array_filter([
    'neu'     => ['Neueste', 'Neueste Beiträge', $feed['neu'] ?? []],
    'beliebt' => ['Oft gelesen', 'Oft gelesen', $feed['beliebt'] ?? []],
], static fn(array $l): bool => $l[2] !== []);
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Neueste und oft gelesene Beiträge</title>
<link rel="stylesheet" href="<?= $e($asset('startseite.css')) ?>">
<script src="<?= $e($asset('startseite.js')) ?>" defer></script>
</head>
<body data-origins="<?= $e(implode(' ', $origins)) ?>">
<div id="modul">
<?php if ($feed !== null): $top = $feed['neu'][0]; ?>
  <div class="leiste">
    <div class="innen">
      <a class="teaser" href="<?= $e($siteUrl . $top['link']) ?>" target="_top">
        <?php if ($top['datum'] > $neuAb): ?><span class="marke">Neu</span><?php endif; ?>
        <span class="teaser-titel"><?= $e($top['titel']) ?></span>
      </a>
      <button type="button" id="schalter" aria-expanded="false" aria-controls="feld"><span class="lang">Neues &amp; Beliebtes</span><span class="kurz">Mehr</span></button>
    </div>
  </div>
  <div id="feld" data-aktiv="neu" hidden>
    <div class="innen">
      <?php if (count($listen) > 1): ?>
      <div class="reiter">
        <?php foreach ($listen as $id => [$kurz]): ?>
        <button type="button" data-liste="<?= $id ?>" aria-pressed="<?= $id === 'neu' ? 'true' : 'false' ?>"><?= $e($kurz) ?></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="listen">
        <?php foreach ($listen as $id => [, $titel, $beitraege]): ?>
        <section data-liste="<?= $id ?>">
          <h2><?= $e($titel) ?></h2>
          <ul>
            <?php foreach ($beitraege as $b): ?>
            <li><a href="<?= $e($siteUrl . $b['link']) ?>" target="_top"><?= $e($b['titel']) ?><small><?= $e($datum($b['datum'])) ?></small></a></li>
            <?php endforeach; ?>
          </ul>
        </section>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php endif; ?>
</div>
</body>
</html>
