<?php
declare(strict_types=1);

/**
 * LoginThrottle – begrenzt Login-Versuche pro IP.
 *
 * Bewusst pro IP und nicht pro Benutzername: eine Sperre auf den Namen könnte
 * jeder von aussen auslösen und damit den Admin aussperren.
 *
 * Der Versuch wird VOR der Passwortprüfung gezählt – sonst kämen parallele
 * Anfragen alle durch, bevor der erste Fehlversuch gespeichert ist.
 *
 * Fehlt die Tabelle (setup/migrate_login_attempts.sql noch nicht ausgeführt)
 * oder ist die DB nicht erreichbar, bleibt der Login ohne Limit möglich.
 */
final class LoginThrottle
{
    public const MAX_ATTEMPTS   = 5;
    public const WINDOW_MINUTES = 15;

    /** Zählt den Versuch und gibt false zurück, wenn das Limit erreicht ist. */
    public static function allow(string $salt): bool
    {
        try {
            $pdo    = Database::get();
            $window = self::WINDOW_MINUTES;
            $ipHash = self::ipHash($salt);

            $pdo->exec("DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL {$window} MINUTE");

            $pdo->prepare('INSERT INTO login_attempts (ip_hash) VALUES (:ip)')
                ->execute([':ip' => $ipHash]);
            $id = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM login_attempts
                 WHERE ip_hash = :ip AND id <= :id
                   AND attempted_at >= NOW() - INTERVAL {$window} MINUTE"
            );
            $stmt->execute([':ip' => $ipHash, ':id' => $id]);

            if ((int) $stmt->fetchColumn() <= self::MAX_ATTEMPTS) {
                return true;
            }

            // Abgewiesene Versuche nicht mitzählen, sonst verlängert jedes
            // erneute Probieren die Sperre.
            $pdo->prepare('DELETE FROM login_attempts WHERE id = :id')->execute([':id' => $id]);
            return false;
        } catch (PDOException $e) {
            error_log('LoginThrottle inaktiv: ' . $e->getMessage());
            return true;
        }
    }

    /** Nach erfolgreichem Login: Zähler dieser IP zurücksetzen. */
    public static function reset(string $salt): void
    {
        try {
            Database::get()
                ->prepare('DELETE FROM login_attempts WHERE ip_hash = :ip')
                ->execute([':ip' => self::ipHash($salt)]);
        } catch (PDOException $e) {
            error_log('LoginThrottle inaktiv: ' . $e->getMessage());
        }
    }

    /**
     * IPv6 wird auf das /64-Netz gekürzt: ein einzelner Anschluss verfügt über
     * das ganze Netz und könnte das Limit sonst mit immer neuen Adressen umgehen.
     */
    public static function ipHash(string $salt, string $purpose = 'login'): string
    {
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $bin = @inet_pton($ip);
        if ($bin !== false && strlen($bin) === 16) {
            $ip = bin2hex(substr($bin, 0, 8));
        }
        return hash('sha256', $salt . '|' . $purpose . '|' . $ip);
    }
}
