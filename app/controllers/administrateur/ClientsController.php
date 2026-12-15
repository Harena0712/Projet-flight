<?php

namespace app\controllers\administrateur;

use app\models\Client;
use app\models\JournalActivite;
use flight\Engine;

class ClientsController
{
    private Engine $app;
    private Client $clients;
    private JournalActivite $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->clients = new Client($app->db());
        $this->journal = new JournalActivite($app->db());
    }

    public function index(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $search = $_GET['search'] ?? '';
        $pageValue = $_GET['page'] ?? '1';
        $error = null;
        if (!is_string($search) || strlen($search) > 100) {
            $search = '';
            $error = 'La recherche saisie est invalide.';
        } else {
            $search = trim($search);
        }
        $page = is_string($pageValue) ? filter_var($pageValue, FILTER_VALIDATE_INT) : false;
        if ($page === false || $page < 1) {
            $page = 1;
            $error = 'Le numéro de page est invalide.';
        }
        $pagination = $this->clients->getPaginated($search, (int) $page, 15);
        $this->app->render('admin/clients/index', [
            'clients' => $pagination['clients'],
            'search' => $search,
            'currentPage' => $pagination['currentPage'],
            'totalPages' => $pagination['totalPages'],
            'totalClients' => $pagination['totalClients'],
            'inputError' => $error,
            'notice' => $_SESSION['clients_notice'] ?? null,
        ]);
        unset($_SESSION['clients_notice']);
    }

    public function show(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }
        $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $client = $clientId === false ? null : $this->clients->getById((int) $clientId);
        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('admin/404/index', ['isAuthenticated' => true]);
            return;
        }

        $this->app->render('admin/clients/show', [
            'client' => $client,
            'csrfToken' => $this->csrfToken(),
            'notice' => $_SESSION['clients_notice'] ?? null,
        ]);
        unset($_SESSION['clients_notice']);
    }

    public function delete(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }
        $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $token = $_POST['csrf_token'] ?? '';
        if (
            $clientId === false
            || !is_string($token)
            || !hash_equals($this->csrfToken(), $token)
        ) {
            $_SESSION['clients_notice'] = 'Votre session a expiré ou la demande est invalide.';
            $this->app->redirect('/clients');
            return;
        }

        $client = $this->clients->getById((int) $clientId);
        if ($client === null) {
            $_SESSION['clients_notice'] = 'Ce client n’existe plus.';
            $this->app->redirect('/clients');
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->app->db()->beginTransaction();
        try {
            if (!$this->clients->softDelete((int) $clientId, $now)) {
                throw new \RuntimeException('Impossible d’archiver ce client.');
            }
            $this->journal->record(
                'suppression',
                'client',
                (int) $clientId,
                'Fiche client archivée : ' . $client['prenom'] . ' ' . $client['nom'] . '.',
                null,
                $now
            );
            $this->app->db()->commit();
        } catch (\Throwable $error) {
            if ($this->app->db()->inTransaction()) {
                $this->app->db()->rollBack();
            }
            throw $error;
        }

        $_SESSION['clients_notice'] = 'La fiche client a été archivée. Les coordonnées conservées dans les commandes restent disponibles.';
        $this->app->redirect('/clients');
    }

    private function requireAdmin(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['auth_user']['id'])) {
            $this->app->redirect('/connexion');
            return false;
        }
        if (!in_array($_SESSION['auth_user']['role'] ?? '', ['admin', 'gestionnaire'], true)) {
            $_SESSION['auth_error'] = 'Cette page est réservée aux administrateurs et aux gestionnaires.';
            $this->app->redirect('/dashboard');
            return false;
        }

        return true;
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}
