<?php

namespace app\controllers;

use flight\Engine;

class AuthentificationController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function showLogin(): void
    {
        $this->startSession();

        if (isset($_SESSION['auth_user']['id'])) {
            $this->app->redirect('/dashboard');
            return;
        }

        $error = $_SESSION['auth_error'] ?? null;
        unset($_SESSION['auth_error']);

        $this->app->render('connexion', [
            'error' => $error,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function login(): void
    {
        $this->startSession();

        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (
            !is_string($submittedToken)
            || !is_string($sessionToken)
            || $sessionToken === ''
            || !hash_equals($sessionToken, $submittedToken)
        ) {
            $this->redirectWithError('Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        if (
            !is_string($email)
            || !is_string($password)
            || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
            || $password === ''
        ) {
            $this->redirectWithError('Adresse e-mail ou mot de passe incorrect.');
            return;
        }

        $stmt = $this->app->db()->prepare(
            'SELECT id, email, mot_de_passe, role
             FROM utilisateurs
             WHERE email = :email AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':email' => trim($email)]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['mot_de_passe'])) {
            $this->redirectWithError('Adresse e-mail ou mot de passe incorrect.');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['auth_user'] = [
            'id' => (int) $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        unset($_SESSION['auth_error'], $_SESSION['csrf_token']);

        $this->app->redirect('/dashboard');
    }

    public function dashboard(): void
    {
        $this->startSession();

        if (!isset($_SESSION['auth_user']['id'])) {
            $this->app->redirect('/connexion');
            return;
        }

        $this->app->render('dashboard');
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'httponly' => true,
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    private function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function redirectWithError(string $message): void
    {
        $_SESSION['auth_error'] = $message;
        $this->app->redirect('/connexion');
    }

    public function logout(): void{

        $this->startSession();

        unset($_SESSION['auth_user'], $_SESSION['csrf_token']);
        session_destroy();

        $this->app->redirect('/connexion');
    }
}
