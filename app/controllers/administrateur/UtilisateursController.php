<?php

namespace app\controllers\administrateur;

use app\models\Utilisateur;
use app\models\EmailVerificationToken;
use app\models\JournalActivite;
use app\utils\EmailLinkMailer;
use flight\Engine;

class UtilisateursController
{
    protected Engine $app;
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

    public function index(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $inputErrors = [];
        $search = $_GET['search'] ?? '';
        if (!is_string($search)) {
            $search = '';
            $inputErrors[] = 'La recherche saisie est invalide.';
        } else {
            $search = trim($search);
            if (strlen($search) > 100) {
                $search = substr($search, 0, 100);
                $inputErrors[] = 'La recherche ne peut pas dépasser 100 caractères.';
            }
        }

        $role = $_GET['role'] ?? '';
        if (!is_string($role) || !in_array($role, ['', 'admin', 'gestionnaire', 'employe'], true)) {
            $role = '';
            $inputErrors[] = 'Le filtre de rôle est invalide.';
        }

        $status = $_GET['status'] ?? '';
        if (!is_string($status) || !in_array($status, ['', 'active', 'inactive'], true)) {
            $status = '';
            $inputErrors[] = 'Le filtre de statut est invalide.';
        }

        $sortOptions = [
            'nom' => 'nom',
            'email' => 'email',
            'role' => 'role',
            'actif' => 'actif',
            'created_at' => 'created_at',
        ];
        $sort = $_GET['sort'] ?? 'nom';
        if (!is_string($sort) || !isset($sortOptions[$sort])) {
            $sort = 'nom';
            $inputErrors[] = 'Le critère de tri est invalide.';
        }

        $direction = $_GET['direction'] ?? 'asc';
        if (!is_string($direction) || !in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
            $inputErrors[] = 'Le sens du tri est invalide.';
        }

        $perPage = $_GET['per_page'] ?? '10';
        if (!is_string($perPage) || !in_array($perPage, ['10', '25', '50'], true)) {
            $perPage = '10';
            $inputErrors[] = 'Le nombre de résultats par page est invalide.';
        }
        $perPage = (int) $perPage;

        $page = $_GET['page'] ?? '1';
        if (!is_string($page) || filter_var($page, FILTER_VALIDATE_INT) === false || (int) $page < 1) {
            $page = 1;
            $inputErrors[] = 'Le numéro de page est invalide.';
        } else {
            $page = (int) $page;
        }

        $pagination = $this->utilisateurModel->getPaginatedUsers(
            $search,
            $role,
            $status,
            $sort,
            $direction,
            $page,
            $perPage
        );

        $this->render('admin/utilisateurs/index', [
            'users' => $pagination['users'],
            'search' => $search,
            'roleFilter' => $role,
            'statusFilter' => $status,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'currentPage' => $pagination['currentPage'],
            'totalPages' => $pagination['totalPages'],
            'totalUsers' => $pagination['totalUsers'],
            'inputError' => $inputErrors === [] ? null : implode(' ', $inputErrors),
            'csrfToken' => $this->csrfToken(),
            'notice' => $_SESSION['users_notice'] ?? null,
        ], [['label' => 'Utilisateurs', 'url' => '/utilisateurs']]);
        unset($_SESSION['users_notice']);
    }

    public function create(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $this->renderForm([], null, 'Ajouter un utilisateur', '/utilisateurs', [
            ['label' => 'Utilisateurs', 'url' => '/utilisateurs'],
            ['label' => 'Ajouter un utilisateur'],
        ]);
    }

    public function store(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }
        $data = $this->validatedUserData($_POST);
        if (!$this->hasValidCsrfToken()) {
            $this->renderForm($data, 'Votre session a expiré. Veuillez réessayer.', 'Ajouter un utilisateur', '/utilisateurs', [
                ['label' => 'Utilisateurs', 'url' => '/utilisateurs'],
                ['label' => 'Ajouter un utilisateur'],
            ]);
            return;
        }

        $error = $this->validateUserData($data, true);
        if ($error !== null) {
            $this->renderForm($data, $error, 'Ajouter un utilisateur', '/utilisateurs', [
                ['label' => 'Utilisateurs', 'url' => '/utilisateurs'],
                ['label' => 'Ajouter un utilisateur'],
            ]);
            return;
        }

        $db = $this->app->db();
        $db->beginTransaction();
        try {
            if (!$this->utilisateurModel->createAccount($data)) {
                throw new \RuntimeException('Impossible de créer le compte utilisateur.');
            }
            $userId = (int) $db->lastInsertId();
            $this->journal->record(
                'creation',
                'utilisateur',
                $userId,
                'Compte créé pour « ' . $data['prenom'] . ' ' . $data['nom'] . ' ».'
            );
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }

        $_SESSION['users_notice'] = 'L’utilisateur a été ajouté.';
        $this->app->redirect('/utilisateurs');
    }

    public function show(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $user = $this->utilisateurModel->getActiveById((int) $id);
        if ($user === null) {
            $this->notFound();
            return;
        }

        $this->render('admin/utilisateurs/show', [
            'user' => $user,
            'notice' => $_SESSION['users_notice'] ?? null,
        ], [
            ['label' => 'Utilisateurs', 'url' => '/utilisateurs'],
            ['label' => $user['prenom'] . ' ' . $user['nom']],
        ]);
        unset($_SESSION['users_notice']);
    }

    public function edit(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $user = $this->utilisateurModel->getActiveById((int) $id);
        if ($user === null) {
            $this->notFound();
            return;
        }

        $this->renderForm($user, null, 'Modifier un utilisateur', '/utilisateurs/' . (int) $id, [
            ['label' => 'Utilisateurs', 'url' => '/utilisateurs'],
            ['label' => $user['prenom'] . ' ' . $user['nom'], 'url' => '/utilisateurs/' . (int) $id],
            ['label' => 'Modifier'],
        ], (int) $id);
    }

    public function update(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $userId = (int) $id;
        $existing = $this->utilisateurModel->getActiveById($userId);
        if ($existing === null) {
            $this->notFound();
            return;
        }

        $data = $this->validatedUserData($_POST);
        if (!$this->hasValidCsrfToken()) {
            $this->renderForm($data, 'Votre session a expiré. Veuillez réessayer.', 'Modifier un utilisateur', '/utilisateurs/' . $userId, [
                ['label' => 'Utilisateurs', 'url' => '/utilisateurs'],
                ['label' => $existing['prenom'] . ' ' . $existing['nom'], 'url' => '/utilisateurs/' . $userId],
                ['label' => 'Modifier'],
            ], $userId);
            return;
        }

        $error = $this->validateUserData($data, false, $userId);
        $isCurrentUser = $userId === (int) $_SESSION['auth_user']['id'];
        if ($error === null && $isCurrentUser && ($data['actif'] !== '1' || $data['role'] !== 'admin')) {
            $error = 'Vous ne pouvez pas désactiver ou rétrograder votre propre compte.';
        }
        if ($error !== null) {
            $this->renderForm($data, $error, 'Modifier un utilisateur', '/utilisateurs/' . $userId, [
                ['label' => 'Utilisateurs', 'url' => '/utilisateurs'],
                ['label' => $existing['prenom'] . ' ' . $existing['nom'], 'url' => '/utilisateurs/' . $userId],
                ['label' => 'Modifier'],
            ], $userId);
            return;
        }

        $emailChanged = $data['email'] !== $existing['email'];
        if ($emailChanged && $data['actif'] !== '1') {
            $this->renderForm($data, 'Activez le compte avant de demander la vérification d’une nouvelle adresse.', 'Modifier un utilisateur', '/utilisateurs/' . $userId, [
                ['label' => 'Utilisateurs', 'url' => '/utilisateurs'],
                ['label' => $existing['prenom'] . ' ' . $existing['nom'], 'url' => '/utilisateurs/' . $userId],
                ['label' => 'Modifier'],
            ], $userId);
            return;
        }

        $db = $this->app->db();
        $db->beginTransaction();
        $verificationToken = null;
        try {
            if (!$this->utilisateurModel->updateAccount($userId, $data)) {
                throw new \RuntimeException('Impossible de modifier le compte utilisateur.');
            }
            if ($emailChanged) {
                $now = gmdate('Y-m-d H:i:s');
                if (!$this->utilisateurModel->stageEmailChange($userId, $data['email'], $now)) {
                    throw new \RuntimeException('Impossible de mettre cette adresse e-mail en attente de vérification.');
                }
                $verificationToken = bin2hex(random_bytes(32));
                $this->verificationTokens->replaceForUser(
                    $userId,
                    $data['email'],
                    'changement_email',
                    $verificationToken,
                    gmdate('Y-m-d H:i:s', time() + 86400),
                    $now
                );
            }
            $this->journal->record(
                'modification',
                'utilisateur',
                $userId,
                'Compte de « ' . $existing['prenom'] . ' ' . $existing['nom'] . ' » modifié.'
            );
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }

        if ($emailChanged && $verificationToken !== null) {
            $config = $this->app->get('app.config');
            $mailer = new EmailLinkMailer(is_array($config) ? $config : []);
            $testLink = $mailer->localLink('/verification-email', $verificationToken);
            $sent = $testLink !== null || $mailer->sendLink(
                $data['email'],
                'Vérifiez votre nouvelle adresse e-mail',
                "Bonjour,\n\nPour remplacer l’adresse e-mail de votre compte, ouvrez ce lien (valable 24 heures) :\n",
                '/verification-email',
                $verificationToken
            );
            $_SESSION['users_notice'] = $sent
                ? 'Les modifications ont été enregistrées. La nouvelle adresse sera activée après vérification.'
                : 'Les modifications sont enregistrées, mais l’e-mail de vérification n’a pas pu être envoyé.';
            if ($testLink !== null) {
                $_SESSION['pending_email_test_link'] = $testLink;
            }
        } else {
            $_SESSION['users_notice'] = 'Les modifications ont été enregistrées.';
        }
        $this->app->redirect('/utilisateurs/' . $userId);
    }

    private function requireAdmin(): bool
    {
        $this->startSession();
        if (!isset($_SESSION['auth_user']['id'])) {
            $this->app->redirect('/connexion');
            return false;
        }
        if (($_SESSION['auth_user']['role'] ?? '') !== 'admin') {
            $_SESSION['auth_error'] = 'Cette page est réservée aux administrateurs.';
            $this->app->redirect('/dashboard');
            return false;
        }

        return true;
    }

    private function render(string $view, array $data, array $breadcrumbs): void
    {
        $data['csrfToken'] = $data['csrfToken'] ?? $this->csrfToken();
        $data['breadcrumbs'] = $breadcrumbs;
        $this->app->render($view, $data);
    }

    private function renderForm(
        array $user,
        ?string $error,
        string $title,
        string $action,
        array $breadcrumbs,
        ?int $userId = null
    ): void {
        $this->render('admin/utilisateurs/form', [
            'user' => $user,
            'error' => $error,
            'title' => $title,
            'action' => $action,
            'userId' => $userId,
            'breadcrumbs' => $breadcrumbs,
            'csrfToken' => $this->csrfToken(),
        ], $breadcrumbs);
    }

    private function validatedUserData(array $input): array
    {
        return [
            'nom' => is_string($input['nom'] ?? null) ? trim($input['nom']) : '',
            'prenom' => is_string($input['prenom'] ?? null) ? trim($input['prenom']) : '',
            'email' => is_string($input['email'] ?? null) ? trim($input['email']) : '',
            'password' => is_string($input['password'] ?? null) ? $input['password'] : '',
            'role' => is_string($input['role'] ?? null) ? $input['role'] : 'employe',
            'actif' => is_string($input['actif'] ?? null) ? $input['actif'] : '',
        ];
    }

    private function validateUserData(array $data, bool $isNew, ?int $userId = null): ?string
    {
        if ($data['nom'] === '' || $data['prenom'] === '') {
            return 'Le nom et le prénom sont obligatoires.';
        }
        $nameLength = function_exists('mb_strlen')
            ? mb_strlen($data['nom'], 'UTF-8')
            : strlen($data['nom']);
        $firstNameLength = function_exists('mb_strlen')
            ? mb_strlen($data['prenom'], 'UTF-8')
            : strlen($data['prenom']);
        if ($nameLength > 100 || $firstNameLength > 100) {
            return 'Le nom et le prénom ne doivent pas dépasser 100 caractères.';
        }
        if (strlen($data['email']) > 254 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            return 'Veuillez saisir une adresse e-mail valide.';
        }
        if (!in_array($data['role'], ['admin', 'gestionnaire', 'employe'], true)) {
            return 'Veuillez sélectionner un rôle valide.';
        }
        if (!in_array($data['actif'], ['0', '1'], true)) {
            return 'Veuillez sélectionner un statut valide.';
        }
        if (
            ($isNew && $data['password'] === '')
            || ($data['password'] !== '' && (
                (function_exists('mb_strlen') ? mb_strlen($data['password'], 'UTF-8') : strlen($data['password'])) < 8
                || strlen($data['password']) > 1024
            ))
        ) {
            return 'Le mot de passe doit contenir au moins 12 caractères (1024 maximum).';
        }

        if ($this->utilisateurModel->emailExists($data['email'], $userId)) {
            return 'Cette adresse e-mail est déjà utilisée.';
        }
        if (!$isNew && $userId !== null) {
            $existing = $this->utilisateurModel->getActiveById($userId);
            if ($existing !== null && $existing['email'] !== $data['email'] && $data['actif'] !== '1') {
                return 'Activez le compte avant de demander la vérification d’une nouvelle adresse.';
            }
        }

        return null;
    }

    private function notFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('admin/404/index', [
            'isAuthenticated' => true,
            'message' => 'Cet utilisateur n’existe pas ou a été supprimé.',
            'csrfToken' => $this->csrfToken(),
        ]);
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
}
