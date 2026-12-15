<?php

namespace app\controllers;

use app\models\Utilisateur;
use app\models\JournalActivite;
use app\models\EmailVerificationToken;
use app\utils\EmailLinkMailer;
use flight\Engine;

class ProfilController
{
    private Engine $app;
    private Utilisateur $utilisateurModel;
    private JournalActivite $journal;
    private EmailVerificationToken $verificationTokens;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->utilisateurModel = new Utilisateur($app->db());
        $this->journal = new JournalActivite($app->db());
        $this->verificationTokens = new EmailVerificationToken($app->db());
    }

    public function show(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            return;
        }

        $notice = $_SESSION['profile_notice'] ?? null;
        unset($_SESSION['profile_notice']);
        $this->renderProfile($user, [], $notice);
    }

    public function updateProfile(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->renderProfile($user, ['profile' => 'Votre session a expiré. Veuillez réessayer.']);
            return;
        }

        $prenom = $this->postedString('prenom');
        $nom = $this->postedString('nom');
        $email = $this->postedString('email');
        if (
            $prenom === null
            || $nom === null
            || $email === null
            || trim($prenom) === ''
            || trim($nom) === ''
            || $this->stringLength(trim($prenom)) > 100
            || $this->stringLength(trim($nom)) > 100
            || strlen(trim($email)) > 254
            || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
        ) {
            $this->renderProfile($user, ['profile' => 'Veuillez saisir un prénom, un nom et une adresse e-mail valides.'], null, [
                'prenom' => $prenom ?? '',
                'nom' => $nom ?? '',
                'email' => $email ?? '',
            ]);
            return;
        }

        $prenom = trim($prenom);
        $nom = trim($nom);
        $email = trim($email);
        $userId = (int) $user['id'];
        if ($this->utilisateurModel->emailExists($email, $userId)) {
            $this->renderProfile($user, ['profile' => 'Cette adresse e-mail est déjà utilisée.'], null, [
                'prenom' => $prenom,
                'nom' => $nom,
                'email' => $email,
            ]);
            return;
        }

        $emailChanged = $email !== $user['email'];
        $verificationToken = null;
        $now = gmdate('Y-m-d H:i:s');
        $db = $this->app->db();
        $db->beginTransaction();
        try {
            if (!$this->utilisateurModel->updateProfile($userId, $prenom, $nom)) {
                $db->rollBack();
                $this->renderProfile($user, ['profile' => 'Impossible de mettre à jour le profil.']);
                return;
            }
            if ($emailChanged) {
                if (!$this->utilisateurModel->stageEmailChange($userId, $email, $now)) {
                    $db->rollBack();
                    $this->renderProfile($user, ['profile' => 'Impossible de mettre cette adresse en attente de vérification.']);
                    return;
                }
                $verificationToken = bin2hex(random_bytes(32));
                $this->verificationTokens->replaceForUser(
                    $userId,
                    $email,
                    'changement_email',
                    $verificationToken,
                    gmdate('Y-m-d H:i:s', time() + 86400),
                    $now
                );
            }
            $this->journal->record('modification', 'utilisateur', $userId, 'Profil personnel modifié.');
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }

        $_SESSION['auth_user']['prenom'] = $prenom;
        $_SESSION['auth_user']['nom'] = $nom;
        if ($emailChanged && $verificationToken !== null) {
            $config = $this->app->get('app.config');
            $mailer = new EmailLinkMailer(is_array($config) ? $config : []);
            $testLink = $mailer->localLink('/verification-email', $verificationToken);
            $sent = $testLink !== null || $mailer->sendLink(
                $email,
                'Vérifiez votre nouvelle adresse e-mail',
                "Bonjour,\n\nPour remplacer l’adresse e-mail de votre compte, ouvrez ce lien (valable 24 heures) :\n",
                '/verification-email',
                $verificationToken
            );
            $_SESSION['profile_notice'] = $sent
                ? 'Votre profil a été mis à jour. La nouvelle adresse sera activée après vérification.'
                : 'Votre profil est mis à jour, mais le lien de vérification n’a pas pu être envoyé.';
            if ($testLink !== null) {
                $_SESSION['pending_email_test_link'] = $testLink;
            }
        } else {
            $_SESSION['profile_notice'] = 'Votre profil a été mis à jour.';
        }
        $this->app->redirect('/profil');
    }

    public function updatePreferences(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->renderProfile($user, ['preferences' => 'Votre session a expiré. Veuillez réessayer.']);
            return;
        }

        $language = $this->postedString('langue');
        $notifications = $this->postedString('notifications_actives');
        if (
            $language === null
            || !in_array($language, ['fr', 'en', 'mg'], true)
            || $notifications === null
            || !in_array($notifications, ['0', '1'], true)
        ) {
            $this->renderProfile($user, ['preferences' => 'Veuillez choisir des paramètres valides.']);
            return;
        }

        $userId = (int) $user['id'];
        $db = $this->app->db();
        $db->beginTransaction();
        try {
            if (!$this->utilisateurModel->updatePreferences($userId, $language, (int) $notifications)) {
                $db->rollBack();
                $this->renderProfile($user, ['preferences' => 'Impossible d’enregistrer vos paramètres.']);
                return;
            }
            $this->journal->record('preferences', 'utilisateur', $userId, 'Préférences du compte modifiées.');
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }

        $_SESSION['profile_notice'] = 'Vos paramètres ont été enregistrés.';
        $this->app->redirect('/profil');
    }

    public function changePassword(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->renderProfile($user, ['password' => 'Votre session a expiré. Veuillez réessayer.']);
            return;
        }

        $currentPassword = $this->postedString('mot_de_passe_actuel');
        $newPassword = $this->postedString('nouveau_mot_de_passe');
        $confirmation = $this->postedString('confirmation_mot_de_passe');
        if ($currentPassword === null || $newPassword === null || $confirmation === null) {
            $this->renderProfile($user, ['password' => 'Veuillez remplir les trois champs du mot de passe.']);
            return;
        }

        $passwordHash = $this->utilisateurModel->getPasswordHashById((int) $user['id']);
        if ($passwordHash === null || !password_verify($currentPassword, $passwordHash)) {
            $this->renderProfile($user, ['password' => 'Le mot de passe actuel est incorrect.']);
            return;
        }

        if (
            $this->stringLength($newPassword) < 8
            || strlen($newPassword) > 1024
            || $newPassword !== $confirmation
        ) {
            $this->renderProfile(
                $user,
                ['password' => 'Le nouveau mot de passe doit contenir au moins 8 caractères et les deux saisies doivent correspondre.']
            );
            return;
        }

        $userId = (int) $user['id'];
        $db = $this->app->db();
        $db->beginTransaction();
        try {
            if (!$this->utilisateurModel->updatePasswordById($userId, password_hash($newPassword, PASSWORD_DEFAULT))) {
                $db->rollBack();
                $this->renderProfile($user, ['password' => 'Impossible de modifier le mot de passe.']);
                return;
            }
            $this->journal->record(
                'changement_mot_de_passe',
                'utilisateur',
                $userId,
                'Mot de passe modifié depuis le profil.'
            );
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }

        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['profile_notice'] = 'Votre mot de passe a été modifié.';
        $this->app->redirect('/profil');
    }

    private function renderProfile(array $user, array $errors = [], ?string $notice = null, array $input = []): void
    {
        $this->app->render('admin/profil/index', [
            'user' => $user,
            'profileInput' => $input,
            'profileError' => $errors['profile'] ?? null,
            'preferencesError' => $errors['preferences'] ?? null,
            'passwordError' => $errors['password'] ?? null,
            'notice' => $notice,
            'csrfToken' => $this->csrfToken(),
            'breadcrumbs' => [['label' => 'Mon profil']],
        ]);
    }

    private function currentUser(): ?array
    {
        $this->startSession();
        $userId = filter_var($_SESSION['auth_user']['id'] ?? null, FILTER_VALIDATE_INT);
        if ($userId === false || $userId === null || $userId < 1) {
            $this->app->redirect('/connexion');
            return null;
        }

        $user = $this->utilisateurModel->getActiveById($userId);
        if ($user === null || (int) $user['actif'] !== 1) {
            unset($_SESSION['auth_user']);
            $this->app->redirect('/connexion');
            return null;
        }

        return $user;
    }

    private function postedString(string $field): ?string
    {
        $value = $_POST[$field] ?? '';

        return is_string($value) ? $value : null;
    }

    private function stringLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function hasValidCsrfToken(): bool
    {
        $token = $_POST['csrf_token'] ?? '';

        return !empty($_SESSION['csrf_token'])
            && is_string($token)
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function csrfToken(): string
    {
        $this->startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}
