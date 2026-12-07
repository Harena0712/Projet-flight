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

    public function index(): void
    {
        $this->app->redirect('/connexion');
    }


    public function showLogin(): void
    {
        $this->startSession();

        if (isset($_SESSION['auth_user']['id'])) {
            $this->app->redirect('/dashboard');
            return;
        }

        $error = $_SESSION['auth_error'] ?? null;
        $notice = $_SESSION['auth_notice'] ?? null;
        unset($_SESSION['auth_error']);
        unset($_SESSION['auth_notice']);

        $this->app->render('connexion', [
            'error' => $error,
            'notice' => $notice,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function showForgotPassword(): void
    {
        $this->startSession();

        $notice = $_SESSION['auth_notice'] ?? null;
        $error = $_SESSION['auth_error'] ?? null;
        unset($_SESSION['auth_notice'], $_SESSION['auth_error']);

        $this->renderForgotPassword($error, $notice);
    }

    public function requestPasswordReset(): void
    {
        $this->startSession();

        if (!$this->hasValidCsrfToken()) {
            $this->renderForgotPassword('Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $email = $_POST['email'] ?? '';
        if (!is_string($email) || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
            $this->renderForgotPassword('Veuillez saisir une adresse e-mail valide.');
            return;
        }

        $email = trim($email);
        $stmt = $this->app->db()->prepare(
            'SELECT id FROM utilisateurs
             WHERE email = :email AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($user) {
            $db = $this->app->db();
            $now = gmdate('Y-m-d H:i:s');
            $rateLimitThreshold = gmdate('Y-m-d H:i:s', time() - 60);
            $recentRequest = $db->prepare(
                'SELECT 1 FROM password_resets
                 WHERE email = :email AND created_at >= :threshold
                 LIMIT 1'
            );
            $recentRequest->execute([
                ':email' => $email,
                ':threshold' => $rateLimitThreshold,
            ]);

            if (!$recentRequest->fetchColumn()) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $expiresAt = gmdate('Y-m-d H:i:s', time() + 3600);

                $db->beginTransaction();
                $delete = $db->prepare('DELETE FROM password_resets WHERE email = :email');
                $delete->execute([':email' => $email]);
                $insert = $db->prepare(
                    'INSERT INTO password_resets (email, token_hash, expires_at, created_at)
                     VALUES (:email, :token_hash, :expires_at, :created_at)'
                );
                $insert->execute([
                    ':email' => $email,
                    ':token_hash' => $tokenHash,
                    ':expires_at' => $expiresAt,
                    ':created_at' => $now,
                ]);
                $db->commit();

                if (!$this->sendPasswordResetEmail($email, $token)) {
                    $deleteToken = $db->prepare(
                        'DELETE FROM password_resets WHERE token_hash = :token_hash'
                    );
                    $deleteToken->execute([':token_hash' => $tokenHash]);
                }
            }
        }

        $this->renderForgotPassword(
            null,
            'Si cette adresse correspond à un compte actif, un lien de réinitialisation lui sera envoyé.'
        );
    }

    public function showResetPassword(): void
    {
        $this->startSession();
        $this->app->response()->header('Cache-Control', 'no-store, private');
        $this->app->response()->header('Referrer-Policy', 'no-referrer');

        $token = $_GET['token'] ?? '';
        $validToken = is_string($token) && $this->findValidResetToken($token) !== null;

        $this->app->render('reinitialiser_mot_de_passe', [
            'csrfToken' => $this->csrfToken(),
            'token' => $validToken ? $token : null,
            'error' => null,
        ]);
    }

    public function resetPassword(): void
    {
        $this->startSession();

        $token = $_POST['token'] ?? '';
        if (!$this->hasValidCsrfToken()) {
            $this->renderResetPassword(
                is_string($token) ? $token : '',
                'Votre session a expiré. Veuillez réessayer.'
            );
            return;
        }

        $password = $_POST['password'] ?? '';
        $passwordConfirmation = $_POST['password_confirmation'] ?? '';
        $passwordLength = is_string($password)
            ? (function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password))
            : 0;
        if (
            !is_string($password)
            || !is_string($passwordConfirmation)
            || $passwordLength < 12
            || strlen($password) > 1024
            || $password !== $passwordConfirmation
        ) {
            $this->renderResetPassword(
                is_string($token) ? $token : '',
                'Le mot de passe doit contenir au moins 12 caractères et les deux saisies doivent correspondre.'
            );
            return;
        }

        if (!is_string($token) || $this->findValidResetToken($token) === null) {
            $this->renderResetPassword('', 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.');
            return;
        }

        $db = $this->app->db();
        $now = gmdate('Y-m-d H:i:s');
        $tokenHash = hash('sha256', $token);
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $db->beginTransaction();
        $reset = $this->findValidResetToken($token);
        if ($reset === null) {
            $db->rollBack();
            $this->renderResetPassword('', 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.');
            return;
        }

        $updateUser = $db->prepare(
            'UPDATE utilisateurs SET mot_de_passe = :password, updated_at = :updated_at
             WHERE email = :email AND actif = 1 AND deleted_at IS NULL'
        );
        $updateUser->execute([
            ':password' => $passwordHash,
            ':updated_at' => $now,
            ':email' => $reset['email'],
        ]);
        if ($updateUser->rowCount() !== 1) {
            $db->rollBack();
            $this->renderResetPassword('', 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.');
            return;
        }

        $markUsed = $db->prepare(
            'UPDATE password_resets SET used_at = :used_at
             WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > :now'
        );
        $markUsed->execute([
            ':used_at' => $now,
            ':token_hash' => $tokenHash,
            ':now' => $now,
        ]);
        if ($markUsed->rowCount() !== 1) {
            $db->rollBack();
            $this->renderResetPassword('', 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.');
            return;
        }
        $db->commit();

        $this->redirectWithNotice('Votre mot de passe a été modifié. Vous pouvez vous connecter.');
        $this->app->redirect('/connexion');
    }

    public function login(): void
    {
        $this->startSession();

        if (!$this->hasValidCsrfToken()) {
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

        $error = $_SESSION['auth_error'] ?? null;
        unset($_SESSION['auth_error']);

        $this->app->render('dashboard', [
            'csrfToken' => $this->csrfToken(),
            'email' => $_SESSION['auth_user']['email'] ?? '',
            'role' => $_SESSION['auth_user']['role'] ?? '',
            'error' => $error,
        ]);
    }

    public function logout(): void
    {
        $this->startSession();

        if (!isset($_SESSION['auth_user']['id'])) {
            $this->app->redirect('/connexion');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $_SESSION['auth_error'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->redirect('/dashboard');
            return;
        }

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
        $this->app->redirect('/connexion');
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

    private function hasValidCsrfToken(): bool
    {
        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        return is_string($submittedToken)
            && is_string($sessionToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

    private function renderForgotPassword(?string $error = null, ?string $notice = null): void
    {
        $this->app->render('mot_de_passe_oublie', [
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'notice' => $notice,
        ]);
    }

    private function renderResetPassword(string $token, string $error): void
    {
        $validToken = $token !== '' && $this->findValidResetToken($token) !== null;
        $this->app->render('reinitialiser_mot_de_passe', [
            'csrfToken' => $this->csrfToken(),
            'token' => $validToken ? $token : null,
            'error' => $error,
        ]);
    }

    private function findValidResetToken(string $token): ?array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }

        $stmt = $this->app->db()->prepare(
            'SELECT email FROM password_resets
             WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > :now
             LIMIT 1'
        );
        $stmt->execute([
            ':token_hash' => hash('sha256', $token),
            ':now' => gmdate('Y-m-d H:i:s'),
        ]);

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    private function sendPasswordResetEmail(string $email, string $token): bool
    {
        $config = $this->app->get('app.config');
        $baseUrl = is_array($config) ? ($config['password_reset']['base_url'] ?? '') : '';
        $fromEmail = is_array($config) ? ($config['password_reset']['from_email'] ?? '') : '';
        $parsedBaseUrl = is_string($baseUrl) ? parse_url($baseUrl) : false;
        $localHosts = ['localhost', '127.0.0.1', '::1'];
        $isLocalHttpUrl = is_array($parsedBaseUrl)
            && ($parsedBaseUrl['scheme'] ?? '') === 'http'
            && in_array($parsedBaseUrl['host'] ?? '', $localHosts, true);

        if (
            !is_string($baseUrl)
            || filter_var($baseUrl, FILTER_VALIDATE_URL) === false
            || !is_array($parsedBaseUrl)
            || (!in_array($parsedBaseUrl['scheme'] ?? '', ['https'], true) && !$isLocalHttpUrl)
            || isset($parsedBaseUrl['user'])
            || isset($parsedBaseUrl['pass'])
            || isset($parsedBaseUrl['query'])
            || isset($parsedBaseUrl['fragment'])
            || !is_string($fromEmail)
            || filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false
        ) {
            error_log('Password reset email is not configured with a valid base URL and sender address.');
            return false;
        }

        $resetUrl = rtrim($baseUrl, '/') . '/reinitialiser-mot-de-passe?token=' . rawurlencode($token);
        $subject = '=?UTF-8?B?' . base64_encode('Réinitialisation de votre mot de passe') . '?=';
        $message = "Bonjour,\n\n"
            . "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable pendant une heure) :\n"
            . $resetUrl
            . "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.\n";
        $headers = [
            'From: ' . $fromEmail,
            'Content-Type: text/plain; charset=UTF-8',
            'X-Mailer: PHP/' . PHP_VERSION,
        ];

        if (!mail($email, $subject, $message, implode("\r\n", $headers))) {
            error_log('Unable to send a password reset email.');
            return false;
        }

        return true;
    }

    private function redirectWithError(string $message): void
    {
        $_SESSION['auth_error'] = $message;
        $this->app->redirect('/connexion');
    }

    private function redirectWithNotice(string $message): void
    {
        $_SESSION['auth_notice'] = $message;
    }
}
