<?php

namespace app\controllers;

use app\models\PasswordReset;
use app\models\EmailVerificationToken;
use app\models\JournalActivite;
use app\models\CommandeClient;
use app\models\Utilisateur;
use app\utils\EmailLinkMailer;
use flight\Engine;

use PDO;

class AuthentificationController
{
    protected Engine $app;
    private Utilisateur $utilisateurModel;
    private PasswordReset $passwordResetModel;
    private EmailVerificationToken $emailVerificationTokens;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = $app->db();
        $this->utilisateurModel = new Utilisateur($db);
        $this->passwordResetModel = new PasswordReset($db);
        $this->emailVerificationTokens = new EmailVerificationToken($db);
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

    public function showRegistration(): void
    {
        $this->startSession();
        $this->renderRegistration();
    }

    public function register(): void
    {
        $this->startSession();
        $input = [
            'nom' => $_POST['nom'] ?? '',
            'prenom' => $_POST['prenom'] ?? '',
            'email' => $_POST['email'] ?? '',
        ];
        $password = $_POST['password'] ?? '';
        $confirmation = $_POST['password_confirmation'] ?? '';
        if (!$this->hasValidCsrfToken()) {
            $this->renderRegistration('Votre session a expiré. Veuillez réessayer.', null, $input);
            return;
        }

        foreach ($input as $value) {
            if (!is_string($value)) {
                $this->renderRegistration('Veuillez saisir des informations valides.', null, []);
                return;
            }
        }
        if (
            !is_string($password)
            || !is_string($confirmation)
            || trim($input['nom']) === ''
            || trim($input['prenom']) === ''
            || $this->stringLength(trim($input['nom'])) > 100
            || $this->stringLength(trim($input['prenom'])) > 100
            || strlen(trim($input['email'])) > 254
            || filter_var(trim($input['email']), FILTER_VALIDATE_EMAIL) === false
            || $this->stringLength($password) < 8
            || strlen($password) > 1024
            || $password !== $confirmation
        ) {
            $this->renderRegistration(
                'Vérifiez les champs. Le mot de passe doit contenir au moins 8 caractères et les deux saisies doivent correspondre.',
                null,
                $input
            );
            return;
        }

        $input['nom'] = trim($input['nom']);
        $input['prenom'] = trim($input['prenom']);
        $input['email'] = trim($input['email']);
        if ($this->utilisateurModel->emailExists($input['email'])) {
            $this->renderRegistration('Cette adresse e-mail est déjà utilisée.', null, $input);
            return;
        }

        $db = $this->app->db();
        $db->beginTransaction();
        try {
            $userId = $this->utilisateurModel->createApplicantAccount([
                'nom' => $input['nom'],
                'prenom' => $input['prenom'],
                'email' => $input['email'],
                'password' => $password,
            ]);
            $now = gmdate('Y-m-d H:i:s');
            $token = bin2hex(random_bytes(32));
            $this->emailVerificationTokens->replaceForUser(
                $userId,
                $input['email'],
                'inscription',
                $token,
                gmdate('Y-m-d H:i:s', time() + 86400),
                $now
            );
            (new JournalActivite($db))->record(
                'inscription_employe',
                'utilisateur',
                $userId,
                'Nouvelle inscription employé : ' . $input['prenom'] . ' ' . $input['nom'] . '.',
                ['prenom' => $input['prenom'], 'nom' => $input['nom'], 'email' => $input['email'], 'role' => 'candidat'],
                $now
            );
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }

        $mailer = $this->emailLinkMailer();
        $testLink = $mailer->localLink('/verification-email', $token);
        $sent = $testLink !== null || $mailer->sendLink(
            $input['email'],
            'Vérifiez votre adresse e-mail',
            "Bonjour,\n\nPour confirmer votre adresse e-mail et activer votre compte employé, ouvrez ce lien (valable 24 heures) :\n",
            '/verification-email',
            $token
        );
        $notice = 'Votre inscription est enregistrée. Confirmez votre adresse e-mail pour activer votre compte employé.';
        $error = $sent ? null : 'Votre inscription est enregistrée, mais le lien n’a pas pu être envoyé. Vous pourrez le demander à nouveau.';
        $this->renderRegistration($error, $notice, [], $testLink);
    }

    public function verifyEmail(): void
    {
        $this->startSession();
        $this->app->response()->header('Cache-Control', 'no-store, private');
        $this->app->response()->header('Referrer-Policy', 'no-referrer');
        $token = $_GET['token'] ?? '';
        $verification = is_string($token) ? $this->emailVerificationTokens->getValidByToken($token) : null;
        if ($verification === null) {
            $this->renderVerification(false, 'Ce lien est invalide ou expiré. Vous pouvez demander un nouveau lien.');
            return;
        }

        $db = $this->app->db();
        $now = gmdate('Y-m-d H:i:s');
        $db->beginTransaction();
        try {
            if (
                !$this->emailVerificationTokens->markUsed($token, $now)
                || !$this->utilisateurModel->verifyEmail(
                    (int) $verification['utilisateur_id'],
                    (string) $verification['email_cible'],
                    $now,
                    $verification['motif'] === 'inscription'
                )
            ) {
                $db->rollBack();
                $this->renderVerification(false, 'Ce lien n’est plus valide. Demandez-en un nouveau.');
                return;
            }
            (new JournalActivite($db))->record(
                'verification_email',
                'utilisateur',
                (int) $verification['utilisateur_id'],
                'Adresse e-mail vérifiée (' . $verification['motif'] . ').',
                null,
                $now
            );
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }

        if (
            isset($_SESSION['auth_user']['id'])
            && (int) $_SESSION['auth_user']['id'] === (int) $verification['utilisateur_id']
            && $verification['motif'] === 'changement_email'
        ) {
            $_SESSION['auth_user']['email'] = $verification['email_cible'];
        }
        $message = $verification['motif'] === 'changement_email'
            ? 'Votre nouvelle adresse e-mail est confirmée et remplace maintenant l’ancienne.'
            : 'Votre adresse e-mail est confirmée. Votre compte employé est activé ; vous pouvez vous connecter.';
        $this->renderVerification(true, $message);
    }

    public function showResendVerification(): void
    {
        $this->startSession();
        $this->renderResendVerification();
    }

    public function resendVerification(): void
    {
        $this->startSession();
        if (!$this->hasValidCsrfToken()) {
            $this->renderResendVerification('Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $email = $_POST['email'] ?? '';
        if (!is_string($email) || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
            $this->renderResendVerification('Veuillez saisir une adresse e-mail valide.', is_string($email) ? $email : '');
            return;
        }

        $email = trim($email);
        $applicant = $this->utilisateurModel->getUnverifiedApplicantByEmail($email);
        $reason = 'inscription';
        if ($applicant === null) {
            $applicant = $this->utilisateurModel->getUserWithPendingEmail($email);
            $reason = 'changement_email';
        }
        $testLink = null;
        if ($applicant !== null) {
            $lastRequest = $this->app->db()->prepare(
                'SELECT MAX(created_at) FROM email_verification_tokens
                 WHERE utilisateur_id = :id AND motif = :reason'
            );
            $lastRequest->execute([':id' => (int) $applicant['id'], ':reason' => $reason]);
            $lastCreatedAt = $lastRequest->fetchColumn();
            if (!is_string($lastCreatedAt) || strtotime($lastCreatedAt) <= time() - 60) {
                $now = gmdate('Y-m-d H:i:s');
                $token = bin2hex(random_bytes(32));
                $this->emailVerificationTokens->replaceForUser(
                    (int) $applicant['id'],
                    $email,
                    $reason,
                    $token,
                    gmdate('Y-m-d H:i:s', time() + 86400),
                    $now
                );
                $mailer = $this->emailLinkMailer();
                $testLink = $mailer->localLink('/verification-email', $token);
                if ($testLink === null) {
                    $mailer->sendLink(
                        $email,
                        'Vérifiez votre adresse e-mail',
                        "Bonjour,\n\nPour confirmer votre adresse e-mail et activer votre compte employé, ouvrez ce lien (valable 24 heures) :\n",
                        '/verification-email',
                        $token
                    );
                }
            }
        }

        $this->renderResendVerification(
            null,
            'Si une inscription employé non vérifiée correspond à cette adresse, un nouveau lien a été envoyé.',
            $email,
            $testLink
        );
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
        if (empty($user['email_verified_at'])) {
            $this->redirectWithError('Veuillez confirmer votre adresse e-mail avant de vous connecter. Le lien peut être renvoyé depuis la page prévue à cet effet.');
            return;
        }
        if ((int) $user['actif'] !== 1 || $user['statut_candidature'] !== 'acceptee') {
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
        $role = $_SESSION['auth_user']['role'] ?? '';
        $pendingClientOrdersCount = $role === 'employe'
            ? (new CommandeClient($this->app->db()))->countPendingForEmployee((int) $_SESSION['auth_user']['id'])
            : 0;

        $this->app->render('admin/tableau_de_bord/index', [
            'csrfToken' => $this->csrfToken(),
            'email' => $_SESSION['auth_user']['email'] ?? '',
            'role' => $role,
            'error' => $error,
            'pendingClientOrdersCount' => $pendingClientOrdersCount,
        ]);
    }

    public function getDashboardData(): void
    {
        $this->startSession();

        header('Content-Type: application/json; charset=utf-8');

        if (!isset($_SESSION['auth_user']['id'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Authentification requise.'
            ]);
            return;
        }

        $periodParam = $_GET['periode'] ?? '7';
        $period = is_string($periodParam)
            ? filter_var($periodParam, FILTER_VALIDATE_INT)
            : false;

        if (!in_array($period, [7, 30, 90], true)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Période invalide.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $db = $this->app->db();
            $today = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
            $todayDate = $today->format('Y-m-d');
            $tomorrowDate = $today->modify('+1 day')->format('Y-m-d');
            $startDate = $today->modify('-' . ($period - 1) . ' days')->format('Y-m-d');

            $ordersTodayStatement = $db->prepare(
                'SELECT COUNT(*) FROM commandes
                 WHERE date_commande >= :today AND date_commande < :tomorrow'
            );
            $ordersTodayStatement->execute([
                ':today' => $todayDate,
                ':tomorrow' => $tomorrowDate,
            ]);
            $ordersToday = (int) $ordersTodayStatement->fetchColumn();

            $ordersByDayStatement = $db->prepare(
                'SELECT DATE(date_commande) AS jour, COUNT(*) AS total
                 FROM commandes
                 WHERE date_commande >= :start_date AND date_commande < :end_date
                 GROUP BY DATE(date_commande)'
            );
            $ordersByDayStatement->execute([
                ':start_date' => $startDate,
                ':end_date' => $tomorrowDate,
            ]);
            $ordersByDay = [];
            foreach ($ordersByDayStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $ordersByDay[$row['jour']] = (int) $row['total'];
            }

            $orderEvolution = [];
            for ($offset = $period - 1; $offset >= 0; $offset--) {
                $date = $today->modify('-' . $offset . ' days')->format('Y-m-d');
                $orderEvolution[] = [
                    'date' => $date,
                    'total' => $ordersByDay[$date] ?? 0,
                ];
            }

            // Statistiques générales
            $sqlStats = "
                SELECT
                    COUNT(*) AS total_produits,
                    COALESCE(SUM(quantite), 0) AS quantite_totale,
                    COALESCE(SUM(prix * quantite), 0) AS valeur_stock,
                    SUM(CASE WHEN quantite = 0 THEN 1 ELSE 0 END) AS produits_rupture,
                    SUM(
                        CASE
                            WHEN quantite > 0 AND quantite <= seuil_minimum
                            THEN 1 ELSE 0
                        END
                    ) AS produits_faibles
                FROM produits
                WHERE deleted_at IS NULL
            ";

            $stats = $db->query($sqlStats)->fetch(PDO::FETCH_ASSOC);

            // Produits à réapprovisionner
            $sqlReapprovisionnement = "
                SELECT id, nom, quantite, seuil_minimum
                FROM produits
                WHERE deleted_at IS NULL
                AND quantite <= seuil_minimum
                ORDER BY quantite ASC, nom ASC
                LIMIT 8
            ";

            $reapprovisionnement = $db
                ->query($sqlReapprovisionnement)
                ->fetchAll(PDO::FETCH_ASSOC);

            // Derniers mouvements
            $sqlMouvements = "
                SELECT
                    m.id,
                    m.type,
                    m.quantite,
                    m.date_mouvement,
                    p.nom AS produit_nom,
                    (
                        p.quantite - COALESCE((
                            SELECT SUM(
                                CASE
                                    WHEN futur.type = 'entree'
                                    THEN futur.quantite
                                    ELSE -futur.quantite
                                END
                            )
                            FROM mouvements futur
                            WHERE futur.produit_id = m.produit_id
                            AND (
                                futur.date_mouvement > m.date_mouvement
                                OR (
                                    futur.date_mouvement = m.date_mouvement
                                    AND futur.id > m.id
                                )
                            )
                        ), 0)
                    ) AS reste
                FROM mouvements m
                INNER JOIN produits p ON p.id = m.produit_id
                ORDER BY m.date_mouvement DESC, m.id DESC
                LIMIT 5
            ";

            $mouvements = $db
                ->query($sqlMouvements)
                ->fetchAll(PDO::FETCH_ASSOC);


            //categorie
            $sqlStockParCategorie = "
                SELECT
                    c.id,
                    c.nom,
                    COUNT(p.id) AS nombre_produits,
                    COALESCE(SUM(p.quantite), 0) AS quantite_totale
                FROM categories c
                LEFT JOIN produits p
                    ON p.categorie_id = c.id
                    AND p.deleted_at IS NULL
                WHERE c.deleted_at IS NULL
                GROUP BY c.id, c.nom
                ORDER BY quantite_totale DESC, c.nom COLLATE NOCASE ASC
            ";

            $stockParCategorie = $db
                ->query($sqlStockParCategorie)
                ->fetchAll(PDO::FETCH_ASSOC);

            $role = $_SESSION['auth_user']['role'] ?? '';
            $clientOrderEvolution = [];
            $clientOrdersToday = 0;
            if (in_array($role, ['admin', 'gestionnaire'], true)) {
                $clientOrdersStatement = $db->prepare(
                    'SELECT DATE(date_commande) AS jour, COUNT(*) AS total
                     FROM commandes_clients
                     WHERE date_commande >= :start_date AND date_commande < :end_date
                     GROUP BY DATE(date_commande)'
                );
                $clientOrdersStatement->execute([
                    ':start_date' => $startDate,
                    ':end_date' => $tomorrowDate,
                ]);
                $clientOrdersByDay = [];
                foreach ($clientOrdersStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $clientOrdersByDay[$row['jour']] = (int) $row['total'];
                }

                for ($offset = $period - 1; $offset >= 0; $offset--) {
                    $date = $today->modify('-' . $offset . ' days')->format('Y-m-d');
                    $clientOrderEvolution[] = [
                        'date' => $date,
                        'total' => $clientOrdersByDay[$date] ?? 0,
                    ];
                }
                $clientOrdersToday = $clientOrdersByDay[$todayDate] ?? 0;
            }

            $administration = null;
            $gestionnaire = null;
            if ($role === 'admin') {
                $clientRevenueStatement = $db->prepare(
                    "SELECT DATE(cc.date_traitement) AS jour,
                            COALESCE(SUM(cl.quantite * cl.prix_unitaire), 0) AS total
                     FROM commandes_clients AS cc
                     INNER JOIN commande_client_lignes AS cl ON cl.commande_client_id = cc.id
                     WHERE cc.statut = 'traitee'
                       AND cc.date_traitement >= :start_date
                       AND cc.date_traitement < :end_date
                     GROUP BY DATE(cc.date_traitement)"
                );
                $clientRevenueStatement->execute([
                    ':start_date' => $startDate,
                    ':end_date' => $tomorrowDate,
                ]);
                $clientRevenueByDay = [];
                foreach ($clientRevenueStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $clientRevenueByDay[$row['jour']] = (float) $row['total'];
                }

                $clientRevenueEvolution = [];
                for ($offset = $period - 1; $offset >= 0; $offset--) {
                    $date = $today->modify('-' . $offset . ' days')->format('Y-m-d');
                    $clientRevenueEvolution[] = [
                        'date' => $date,
                        'total' => $clientRevenueByDay[$date] ?? 0,
                    ];
                }
                $pendingClientOrders = (int) $db->query(
                    "SELECT COUNT(*) FROM commandes_clients
                     WHERE statut IN ('en_attente', 'assignee', 'en_preparation')"
                )->fetchColumn();
                $administration = [
                    'valeur_stock' => (float) $stats['valeur_stock'],
                    'commandes_clients' => [
                        'aujourd_hui' => $clientOrdersToday,
                        'periode' => array_sum(array_column($clientOrderEvolution, 'total')),
                        'evolution' => $clientOrderEvolution,
                    ],
                    'recettes_clients' => [
                        'periode' => array_sum(array_column($clientRevenueEvolution, 'total')),
                        'evolution' => $clientRevenueEvolution,
                    ],
                    'commandes_clients_a_traiter' => $pendingClientOrders,
                ];
            } elseif ($role === 'gestionnaire') {
                $clientOrderStatuses = [
                    'en_attente' => 0,
                    'assignee' => 0,
                    'en_preparation' => 0,
                    'traitee' => 0,
                    'annulee' => 0,
                ];
                $clientOrderStatusesStatement = $db->query(
                    'SELECT statut, COUNT(*) AS total
                     FROM commandes_clients
                     GROUP BY statut'
                );
                foreach ($clientOrderStatusesStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    if (array_key_exists($row['statut'], $clientOrderStatuses)) {
                        $clientOrderStatuses[$row['statut']] = (int) $row['total'];
                    }
                }

                $treatedTodayStatement = $db->prepare(
                    "SELECT COUNT(*) FROM commandes_clients
                     WHERE statut = 'traitee'
                       AND date_traitement >= :today
                       AND date_traitement < :tomorrow"
                );
                $treatedTodayStatement->execute([
                    ':today' => $todayDate,
                    ':tomorrow' => $tomorrowDate,
                ]);

                $activeEmployees = (int) $db->query(
                    "SELECT COUNT(*) FROM utilisateurs
                     WHERE role = 'employe' AND actif = 1 AND deleted_at IS NULL"
                )->fetchColumn();

                $gestionnaire = [
                    'commandes_clients' => [
                        'aujourd_hui' => $clientOrdersToday,
                        'periode' => array_sum(array_column($clientOrderEvolution, 'total')),
                        'evolution' => $clientOrderEvolution,
                    ],
                    'commandes_a_attribuer' => $clientOrderStatuses['en_attente'],
                    'commandes_en_cours' => $clientOrderStatuses['assignee'] + $clientOrderStatuses['en_preparation'],
                    'commandes_traitees_aujourd_hui' => (int) $treatedTodayStatement->fetchColumn(),
                    'employes_actifs' => $activeEmployees,
                ];
            }

            $response = [
                'success' => true,

                'stats' => [
                    'total_produits' => (int) $stats['total_produits'],
                    'quantite_totale' => (int) $stats['quantite_totale'],
                    'produits_faibles' => (int) $stats['produits_faibles'],
                    'produits_rupture' => (int) $stats['produits_rupture']
                ],

                'commandes' => [
                    'aujourd_hui' => $ordersToday,
                    'periode' => $period,
                    'evolution' => $orderEvolution,
                ],

                'reapprovisionnement' => $reapprovisionnement,

                'mouvements' => $mouvements,

                'categories' => $stockParCategorie

            ];
            if ($administration !== null) {
                $response['administration'] = $administration;
            }
            if ($gestionnaire !== null) {
                $response['gestionnaire'] = $gestionnaire;
            }

            echo json_encode($response, JSON_UNESCAPED_UNICODE);

        } catch (\Throwable $e) {
            error_log('Erreur dashboard : ' . $e->getMessage());

            http_response_code(500);

            echo json_encode([
                'success' => false,
                'message' => 'Impossible de charger les données du tableau de bord.'
            ], JSON_UNESCAPED_UNICODE);
        }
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
        return $this->emailLinkMailer()->localLink('/reinitialiser-mot-de-passe', $token);
    }

    private function sendPasswordResetEmail(string $email, string $token): bool
    {
        return $this->emailLinkMailer()->sendLink(
            $email,
            'Réinitialisation de votre mot de passe',
            "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable pendant une heure) :\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.\n",
            '/reinitialiser-mot-de-passe',
            $token
        );
    }

    private function emailLinkMailer(): EmailLinkMailer
    {
        $config = $this->app->get('app.config');

        return new EmailLinkMailer(is_array($config) ? $config : []);
    }

    private function renderRegistration(
        ?string $error = null,
        ?string $notice = null,
        array $input = [],
        ?string $testLink = null
    ): void {
        $this->app->render('auth/inscription', [
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'notice' => $notice,
            'input' => $input,
            'testLink' => $testLink,
        ]);
    }

    private function renderVerification(bool $verified, string $message): void
    {
        $this->app->render('auth/verification_email', [
            'verified' => $verified,
            'message' => $message,
        ]);
    }

    private function renderResendVerification(
        ?string $error = null,
        ?string $notice = null,
        string $email = '',
        ?string $testLink = null
    ): void {
        $this->app->render('auth/renvoyer_verification', [
            'csrfToken' => $this->csrfToken(),
            'error' => $error,
            'notice' => $notice,
            'email' => $email,
            'testLink' => $testLink,
        ]);
    }

    private function stringLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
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
