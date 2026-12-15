<?php

namespace app\middlewares;

class AuthMiddleware
{
    public function before(array $params): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }


        $userId = filter_var($_SESSION['auth_user']['id'] ?? null, FILTER_VALIDATE_INT);
        if ($userId === false || $userId === null || $userId < 1) {
            \Flight::redirect('/connexion');
            exit;
        }

        $stmt = \Flight::db()->prepare(
            'SELECT session_version FROM utilisateurs
             WHERE id = :id AND actif = 1 AND email_verified_at IS NOT NULL
               AND statut_candidature = \'acceptee\' AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $currentVersion = $stmt->fetchColumn();
        $sessionVersion = filter_var(
            $_SESSION['auth_user']['session_version'] ?? 0,
            FILTER_VALIDATE_INT
        );

        if ($currentVersion === false || $sessionVersion === false || (int) $currentVersion !== $sessionVersion) {
            $this->invalidateSession();
        }
    }

    private function invalidateSession(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookie['path'],
                'domain' => $cookie['domain'],
                'secure' => $cookie['secure'],
                'httponly' => $cookie['httponly'],
                'samesite' => $cookie['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
        \Flight::redirect('/connexion');
        exit;
    }
}