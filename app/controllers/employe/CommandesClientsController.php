<?php

namespace app\controllers\employe;

use app\models\CommandeClient;
use app\models\CommandeClientLigne;
use app\models\JournalActivite;
use app\models\Mouvement;
use flight\Engine;
use PDO;
use Throwable;

class CommandesClientsController
{
    private Engine $app;
    private PDO $db;
    private CommandeClient $commandes;
    private CommandeClientLigne $lignes;
    private JournalActivite $journal;
    private Mouvement $mouvements;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->db = $app->db();
        $this->commandes = new CommandeClient($this->db);
        $this->lignes = new CommandeClientLigne($this->db);
        $this->journal = new JournalActivite($this->db);
        $this->mouvements = new Mouvement($this->db);
    }

    public function index(): void
    {
        $employeeId = $this->requireEmployee();
        if ($employeeId === null) {
            return;
        }

        $status = $_GET['status'] ?? '';
        if (!is_string($status) || !in_array($status, ['', 'assignee', 'en_preparation', 'traitee'], true)) {
            $status = '';
        }
        $pageValue = $_GET['page'] ?? '1';
        $page = is_string($pageValue) ? filter_var($pageValue, FILTER_VALIDATE_INT) : false;
        if ($page === false || $page < 1) {
            $page = 1;
        }

        $pagination = $this->commandes->getPaginated('', $status, $page, 15, $employeeId);
        $notice = $_SESSION['client_order_notice'] ?? null;
        $actionError = $_SESSION['client_order_error'] ?? null;
        unset($_SESSION['client_order_notice'], $_SESSION['client_order_error']);
        $this->app->render('employe/commandes/index', [
            'commandes' => $pagination['commandes'],
            'status' => $status,
            'currentPage' => $pagination['currentPage'],
            'totalPages' => $pagination['totalPages'],
            'totalCommandes' => $pagination['totalCommandes'],
            'pendingClientOrdersCount' => $this->commandes->countPendingForEmployee($employeeId),
            'notice' => $notice,
            'actionError' => $actionError,
        ]);
    }

    public function show(string $id): void
    {
        $employeeId = $this->requireEmployee();
        if ($employeeId === null) {
            return;
        }

        $commandeId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $commande = $commandeId === false ? null : $this->commandes->getById((int) $commandeId);
        if ($commande === null || (int) $commande['employe_id'] !== $employeeId) {
            $this->renderNotFound();
            return;
        }

        $this->app->render('employe/commandes/show', [
            'commande' => $commande,
            'csrfToken' => $this->csrfToken(),
            'pendingClientOrdersCount' => $this->commandes->countPendingForEmployee($employeeId),
            'notice' => $_SESSION['client_order_notice'] ?? null,
            'actionError' => $_SESSION['client_order_error'] ?? null,
        ]);
        unset($_SESSION['client_order_notice'], $_SESSION['client_order_error']);
    }

    public function process(string $id): void
    {
        $employeeId = $this->requireEmployee();
        if ($employeeId === null) {
            return;
        }
        $commandeId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($commandeId === false || !$this->hasValidCsrfToken()) {
            $_SESSION['client_order_error'] = 'La demande est invalide ou votre session a expiré.';
            $this->app->redirect('/employe/commandes');
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        try {
            $this->db->beginTransaction();
            $commande = $this->commandes->getById((int) $commandeId);
            if (
                $commande === null
                || (int) $commande['employe_id'] !== $employeeId
                || $commande['statut'] !== 'en_preparation'
            ) {
                throw new \DomainException('Cette commande ne vous est pas attribuée ou a déjà été traitée.');
            }
            if ($commande['lignes'] === []) {
                throw new \DomainException('La commande ne contient aucun article.');
            }

            foreach ($commande['lignes'] as $line) {
                if ($line['mouvement_id'] !== null || $line['produit_id'] === null) {
                    throw new \DomainException('Une ligne ne peut pas être préparée : produit introuvable ou déjà traitée.');
                }

                $productQuery = $this->db->prepare(
                    'SELECT id, nom, quantite FROM produits
                     WHERE id = :id AND deleted_at IS NULL'
                );
                $productQuery->execute([':id' => (int) $line['produit_id']]);
                $product = $productQuery->fetch(PDO::FETCH_ASSOC);
                if (!$product) {
                    throw new \DomainException('Un des produits de la commande est introuvable.');
                }

                $update = $this->db->prepare(
                    'UPDATE produits
                     SET quantite = quantite - :quantite, updated_at = :updated_at
                     WHERE id = :id AND deleted_at IS NULL AND quantite >= :minimum'
                );
                $update->execute([
                    ':quantite' => (int) $line['quantite'],
                    ':updated_at' => $now,
                    ':id' => (int) $line['produit_id'],
                    ':minimum' => (int) $line['quantite'],
                ]);
                if ($update->rowCount() !== 1) {
                    throw new \DomainException('Stock insuffisant pour le produit « ' . $product['nom'] . ' ».');
                }

                $movementId = $this->mouvements->create([
                    'produit_id' => (int) $line['produit_id'],
                    'utilisateur_id' => $employeeId,
                    'type' => 'sortie',
                    'quantite' => (int) $line['quantite'],
                    'commentaire' => 'Préparation commande client ' . $commande['reference'],
                    'date_mouvement' => $now,
                    'created_at' => $now,
                ]);
                if (!$this->lignes->linkMovement((int) $line['id'], $movementId)) {
                    throw new \RuntimeException('Impossible de relier le mouvement à la ligne de commande.');
                }
            }

            if (!$this->commandes->markProcessed((int) $commandeId, $employeeId, $now)) {
                throw new \RuntimeException('La commande ne peut pas être marquée comme traitée.');
            }
            $this->journal->record(
                'commande_client_traitee',
                'commande_client',
                (int) $commandeId,
                'Commande client ' . $commande['reference'] . ' préparée et mouvements de sortie créés.',
                null,
                $now
            );
            $this->db->commit();
        } catch (\DomainException $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $_SESSION['client_order_error'] = $error->getMessage();
            $this->app->redirect('/employe/commandes/' . (int) $commandeId);
            return;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur traitement commande client : ' . $error->getMessage());
            $_SESSION['client_order_error'] = 'La commande n’a pas pu être traitée. Vérifiez le stock et réessayez.';
            $this->app->redirect('/employe/commandes/' . (int) $commandeId);
            return;
        }

        $_SESSION['client_order_notice'] = 'Commande traitée et mouvements de stock enregistrés.';
        $this->app->redirect('/employe/commandes/' . (int) $commandeId);
    }

    public function startPreparation(string $id): void
    {
        $employeeId = $this->requireEmployee();
        if ($employeeId === null) {
            return;
        }
        $commandeId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($commandeId === false || !$this->hasValidCsrfToken()) {
            $_SESSION['client_order_error'] = 'La demande est invalide ou votre session a expiré.';
            $this->app->redirect('/employe/commandes');
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        try {
            $this->db->beginTransaction();
            if (!$this->commandes->markInPreparation((int) $commandeId, $employeeId, $now)) {
                throw new \DomainException('Cette commande ne vous est pas attribuée ou a déjà commencé.');
            }
            $this->journal->record(
                'commande_client_preparation',
                'commande_client',
                (int) $commandeId,
                'Employé #' . $employeeId . ' a commencé la préparation de la commande.',
                null,
                $now
            );
            $this->db->commit();
        } catch (\DomainException $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $_SESSION['client_order_error'] = $error->getMessage();
            $this->app->redirect('/employe/commandes/' . (int) $commandeId);
            return;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur début préparation commande client : ' . $error->getMessage());
            $_SESSION['client_order_error'] = 'La préparation n’a pas pu démarrer. Réessayez.';
            $this->app->redirect('/employe/commandes/' . (int) $commandeId);
            return;
        }

        $_SESSION['client_order_notice'] = 'La commande est maintenant en préparation.';
        $this->app->redirect('/employe/commandes/' . (int) $commandeId);
    }

    private function requireEmployee(): ?int
    {
        $this->startSession();
        $userId = filter_var($_SESSION['auth_user']['id'] ?? null, FILTER_VALIDATE_INT);
        if ($userId === false || $userId === null || $userId < 1) {
            $this->app->redirect('/connexion');
            return null;
        }
        $roleQuery = $this->db->prepare(
            'SELECT role FROM utilisateurs
             WHERE id = :id AND actif = 1 AND deleted_at IS NULL'
        );
        $roleQuery->execute([':id' => $userId]);
        if ($roleQuery->fetchColumn() !== 'employe') {
            $this->app->response()->status(403);
            $this->app->render('admin/404/index', [
                'isAuthenticated' => true,
                'message' => 'Cette fonction est réservée aux employés.',
            ]);
            return null;
        }

        return (int) $userId;
    }

    private function renderNotFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('admin/404/index', [
            'isAuthenticated' => true,
            'message' => 'Cette commande ne vous est pas attribuée ou est introuvable.',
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
