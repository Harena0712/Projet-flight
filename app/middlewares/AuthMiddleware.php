<?php

namespace app\middlewares;

class AuthMiddleware
{
    public function before(array $params): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['auth_user']['id'])) {
            \Flight::redirect('/connexion');
            exit;
        }
    }
}