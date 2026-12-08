<?php

namespace app\controllers;

use app\models\PasswordReset;
use app\models\Utilisateur;
use app\models\JournalActivite;
use flight\Engine;

class AuthentificationController
{
    protected Engine $app;
    private Utilisateur $utilisateurModel;
    private PasswordReset $passwordResetModel;
    private JournalActivite $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = $app->db();
        $this->utilisateurModel = new Utilisateur($db);
        $this->passwordResetModel = new PasswordReset($db);
        $this->journal = new JournalActivite($db);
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
            $this->renderForgotPassword(
                'Veuillez saisir une adresse e-mail valide.',
                null,
                is_string($email) ? $email : ''
            );
            return;
        }

        $email = trim($email);
        $now = gmdate('Y-m-d H:i:s');
        $rateLimitThreshold = gmdate('Y-m-d H:i:s', time() - 3600);
        $requesterAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $requesterHash = hash('sha256', is_string($requesterAddress) ? $requesterAddress : '');

        if (!$this->passwordResetModel->recordRequestIfAllowed($requesterHash, $now, $rateLimitThreshold, 5)) {
            $this->renderForgotPassword(
                null,
                'Trop de demandes ont été effectuées. Veuillez réessayer dans une heure.',
                $email
            );
            return;
        }

        $testResetLink = null;
        $user = $this->utilisateurModel->getActiveByEmail($email);
        if ($user !== null) {
            $token = bin2hex(random_bytes(32));
            $expiresAt = gmdate('Y-m-d H:i:s', time() + 1800);

            $this->passwordResetModel->replaceForUser(
                (int) $user['id'],
                (string) $user['email'],
                $token,
                $expiresAt,
                $now
            );

            $testResetLink = $this->localPasswordResetLink($token);
            if ($testResetLink === null && !$this->sendPasswordResetEmail((string) $user['email'], $token)) {
                $this->passwordResetModel->deleteByToken($token);
            }
        }

        $this->renderForgotPassword(
            null,
            'Si cette adresse existe, un lien de réinitialisation vous a été envoyé.',
            $email,
            $testResetLink
        );
    }

    public function showResetPassword(): void
    {
        $this->startSession();
        $this->app->response()->header('Cache-Control', 'no-store, private');
        $this->app->response()->header('Referrer-Policy', 'no-referrer');

        $token = $_GET['token'] ?? '';
        $this->renderResetPassword(is_string($token) ? $token : '');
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

        if (!is_string($token) || $this->passwordResetModel->getValidByToken($token) === null) {
            $this->renderResetPassword(is_string($token) ? $token : '');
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
            || $passwordLength < 8
            || strlen($password) > 1024
            || $password !== $passwordConfirmation
        ) {
            $passwordError = !is_string($password) || $passwordLength < 8
                ? 'Le nouveau mot de passe doit contenir au moins 8 caractères.'
                : (strlen($password) > 1024
                    ? 'Le nouveau mot de passe est trop long.'
                    : 'Les deux mots de passe ne correspondent pas.');
            $this->renderResetPassword(
                $token,
                $passwordError
            );
            return;
        }

        $db = $this->app->db();
        $now = gmdate('Y-m-d H:i:s');
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $db->beginTransaction();
        $reset = $this->passwordResetModel->getValidByToken($token);
        if ($reset === null) {
            $db->rollBack();
            $this->renderResetPassword($token);
            return;
        }

        if (!$this->passwordResetModel->markUsed($token, $now)) {
            $db->rollBack();
            $this->renderResetPassword($token);
            return;
        }

        if (!$this->utilisateurModel->updatePasswordAndRevokeSessions(
            (int) $reset['id'],
            $passwordHash,
            $now
        )) {
            $db->rollBack();
            $this->renderResetPassword($token);
            return;
        }
        $this->journal->record(
            'reinitialisation_mot_de_passe',
            'utilisateur',
            (int) $reset['id'],
            'Mot de passe réinitialisé via le lien de récupération.',
            $reset,
            $now
        );
        $db->commit();

        if ((int) ($_SESSION['auth_user']['id'] ?? 0) === (int) $reset['id']) {
            unset($_SESSION['auth_user']);
        }
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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

        $user = $this->utilisateurModel->getLoginCredentials(trim($email));

        if (!$user || !password_verify($password, $user['mot_de_passe'])) {
            $this->redirectWithError('Adresse e-mail ou mot de passe incorrect.');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['auth_user'] = [
            'id' => (int) $user['id'],
            'prenom' => $user['prenom'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role' => $user['role'],
            'session_version' => (int) $user['session_version'],
        ];
        $this->journal->record(
            'connexion',
            'session',
            null,
            'Connexion réussie.',
            $user
        );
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

        $this->app->render('admin/tableau_de_bord/index', [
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

        $this->journal->record('deconnexion', 'session', null, 'Déconnexion.');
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

    private function renderForgotPassword(
        ?string $error = null,
        ?string $notice = null,
        string $email = '',
        ?string $testResetLink = null
    ): void
    {
        $this->app->render('mot_de_passe_oublie', [
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'notice' => $notice,
            'email' => $email,
            'testResetLink' => $testResetLink,
        ]);
    }

    private function renderResetPassword(string $token, ?string $error = null): void
    {
        $reset = $token !== '' ? $this->passwordResetModel->getValidByToken($token) : null;
        if ($reset === null) {
            if ($token !== '' && $this->passwordResetModel->tokenExists($token)) {
                $error = 'Lien invalide ou expiré. Demandez-en un nouveau.';
            } else {
                $this->app->response()->status(404);
                $error = 'Lien invalide.';
            }
        }

        $this->app->render('reinitialiser_mot_de_passe', [
            'csrfToken' => $this->csrfToken(),
            'token' => $reset !== null ? $token : null,
            'error' => $error,
        ]);
    }

    private function localPasswordResetLink(string $token): ?string
    {
        $config = $this->app->get('app.config');
        $baseUrl = is_array($config) ? ($config['password_reset']['base_url'] ?? '') : '';
        $parsedBaseUrl = is_string($baseUrl) ? parse_url($baseUrl) : false;
        $localHosts = ['localhost', '127.0.0.1', '::1', '[::1]'];
        $requestAddress = $_SERVER['REMOTE_ADDR'] ?? '';

        if (
            !is_string($baseUrl)
            || !is_array($parsedBaseUrl)
            || ($parsedBaseUrl['scheme'] ?? '') !== 'http'
            || !in_array($parsedBaseUrl['host'] ?? '', $localHosts, true)
            || !is_string($requestAddress)
            || !in_array($requestAddress, ['127.0.0.1', '::1'], true)
            || isset($parsedBaseUrl['user'])
            || isset($parsedBaseUrl['pass'])
            || isset($parsedBaseUrl['query'])
            || isset($parsedBaseUrl['fragment'])
        ) {
            return null;
        }

        return rtrim($baseUrl, '/') . '/reinitialiser-mot-de-passe?token=' . rawurlencode($token);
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
