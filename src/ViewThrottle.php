<?php
declare(strict_types=1);

require_once __DIR__ . '/LoginThrottle.php';

/**
 * ViewThrottle – begrenzt, wie oft eine IP denselben Beitrag pro Tag zählt.
 *
 * Seit "Oft gelesen" öffentlich auf der Startseite steht, lohnt es sich, einen
 * Beitrag hochzuklicken. Der Fingerprint hilft dagegen nicht: er enthält den
 * User-Agent, den der Aufrufer frei wählt.
 *
 * Bewusst je Beitrag statt über alle Seiten: hinter einer IP stecken bei
 * Mobilfunk und Clubhaus-WLAN viele Leute, ein Gesamtlimit träfe die Falschen.
 *
 * Fehlt die Tabelle (setup/migrate_view_throttle.sql noch nicht ausgeführt),
 * zählt alles wie bisher.
 */
final class ViewThrottle
{
    public const MAX_PER_DAY = 10;

    /** @param string $url normalisierte URL */
    public static function allow(PDO $pdo, string $salt, string $url): bool
    {
        if (!str_starts_with($url, '/beitrag/')) return true;

        try {
            $today = date('Y-m-d');
            $key   = LoginThrottle::ipHash($salt, 'view|' . $today . '|' . $url);

            $pdo->prepare('DELETE FROM view_throttle WHERE day < :day')->execute([':day' => $today]);
            $pdo->prepare(
                'INSERT INTO view_throttle (key_hash, day, hits) VALUES (:k, :day, 1)
                 ON DUPLICATE KEY UPDATE hits = hits + 1'
            )->execute([':k' => $key, ':day' => $today]);

            $stmt = $pdo->prepare('SELECT hits FROM view_throttle WHERE key_hash = :k');
            $stmt->execute([':k' => $key]);
            return (int) $stmt->fetchColumn() <= self::MAX_PER_DAY;
        } catch (PDOException $e) {
            error_log('ViewThrottle inaktiv: ' . $e->getMessage());
            return true;
        }
    }
}
