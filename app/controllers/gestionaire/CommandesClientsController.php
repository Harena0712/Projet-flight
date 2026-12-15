<?php

namespace app\controllers\gestionaire;

use app\models\CommandeClient;
use app\models\JournalActivite;
use app\models\Utilisateur;
use flight\Engine;
use PDO;

class CommandesClientsController
{
    private Engine $app;
    private PDO $db;
    private CommandeClient $commandes;
    private JournalActivite $journal;
    private Utilisateur $utilisateurs;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->db = $app->db();
        $this->commandes = new CommandeClient($this->db);
        $this->journal = new JournalActivite($this->db);
        $this->utilisateurs = new Utilisateur($this->db);
    }

    public function index(): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';
        $pageValue = $_GET['page'] ?? '1';
        $error = null;
        if (!is_string($search)) {
            $search = '';
            $error = 'La recherche saisie est invalide.';
        } else {
            $search = trim($search);
            if (strlen($search) > 100) {
                $search = substr($search, 0, 100);
                $error = 'La recherche ne peut pas dépasser 100 caractères.';
            }
        }
        if (!is_string($status) || !in_array($status, ['', 'en_attente', 'assignee', 'en_preparation', 'traitee', 'annulee'], true)) {
            $status = '';
            $error = 'Le statut de commande est invalide.';
        }
        if (!is_string($pageValue) || filter_var($pageValue, FILTER_VALIDATE_INT) === false || (int) $pageValue < 1) {
            $page = 1;
            $error = 'Le numéro de page est invalide.';
        } else {
            $page = (int) $pageValue;
        }

        $pagination = $this->commandes->getPaginated($search, $status, $page, 15);
        $notice = $_SESSION['client_order_notice'] ?? null;
        $flashError = $_SESSION['client_order_error'] ?? null;
        unset($_SESSION['client_order_notice'], $_SESSION['client_order_error']);

        $this->app->render('gestionaire/commandes/index', [
            'commandes' => $pagination['commandes'],
            'search' => $search,
            'status' => $status,
            'currentPage' => $pagination['currentPage'],
            'totalPages' => $pagination['totalPages'],
            'totalCommandes' => $pagination['totalCommandes'],
            'inputError' => $error,
            'notice' => $notice,
            'actionError' => $flashError,
        ]);
    }

    public function show(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $commandeId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $commande = $commandeId === false ? null : $this->commandes->getById((int) $commandeId);
        if ($commande === null) {
            $this->renderNotFound();
            return;
        }

        $this->app->render('gestionaire/commandes/show', [
            'commande' => $commande,
            'employees' => $this->utilisateurs->getActiveEmployees(),
            'csrfToken' => $this->csrfToken(),
            'notice' => $_SESSION['client_order_notice'] ?? null,
            'actionError' => $_SESSION['client_order_error'] ?? null,
        ]);
        unset($_SESSION['client_order_notice'], $_SESSION['client_order_error']);
    }

    public function assign(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }
        $commandeId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $employeeId = filter_var($_POST['employee_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$this->hasValidCsrfToken() || $commandeId === false || $employeeId === false) {
            $_SESSION['client_order_error'] = 'La demande d’attribution est invalide ou votre session a expiré.';
            $this->app->redirect('/gestionnaire/commandes');
            return;
        }

        $managerId = (int) $_SESSION['auth_user']['id'];
        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            if (!$this->commandes->assignToEmployee((int) $commandeId, (int) $employeeId, $managerId, $now)) {
                $this->db->rollBack();
                $_SESSION['client_order_error'] = 'La commande ne peut pas être attribuée à cet employé.';
                $this->app->redirect('/gestionnaire/commandes/' . (int) $commandeId);
                return;
            }
            $this->journal->record(
                'commande_client_attribution',
                'commande_client',
                (int) $commandeId,
                'Commande client attribuée à l’employé #' . (int) $employeeId . '.',
                null,
                $now
            );
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        $_SESSION['client_order_notice'] = 'La commande a été attribuée.';
        $this->app->redirect('/gestionnaire/commandes/' . (int) $commandeId);
    }

    private function requireManager(): bool
    {
        $this->startSession();
        if (!isset($_SESSION['auth_user']['id'])) {
            $this->app->redirect('/connexion');
            return false;
        }
        $userId = filter_var($_SESSION['auth_user']['id'] ?? null, FILTER_VALIDATE_INT);
        if ($userId === false || $userId === null || $userId < 1) {
            $this->app->redirect('/connexion');
            return false;
        }
        $roleQuery = $this->db->prepare(
            'SELECT role FROM utilisateurs
             WHERE id = :id AND actif = 1 AND deleted_at IS NULL'
        );
        $roleQuery->execute([':id' => $userId]);
        if (!in_array($roleQuery->fetchColumn(), ['admin', 'gestionnaire'], true)) {
            $this->app->response()->status(403);
            $this->app->render('admin/404/index', [
                'isAuthenticated' => true,
                'message' => 'Cette fonction est réservée au gestionnaire.',
            ]);
            return false;
        }

        return true;
    }

    private function renderNotFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('admin/404/index', [
            'isAuthenticated' => true,
            'message' => 'Cette commande client est introuvable.',
        ]);
    }

    private function hasValidCsrfToken(): bool
    {
        $submitted = $_POST['csrf_token'] ?? '';
        $expected = $_SESSION['csrf_token'] ?? '';

        return is_string($submitted)
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $submitted);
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
