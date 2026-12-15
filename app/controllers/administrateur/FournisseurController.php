<?php

namespace app\controllers\administrateur;

use app\models\Fournisseur;
use app\models\JournalActivite;
use flight\Engine;
use PDO;
use PDOException;

class FournisseurController
{
    private Engine $app;
    private PDO $db;
    private Fournisseur $fournisseur;
    private JournalActivite $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->db = $app->db();
        $this->fournisseur = new Fournisseur($this->db);
        $this->journal = new JournalActivite($this->db);
    }

    public function index(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $search = $_GET['search'] ?? '';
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

        $notice = $_SESSION['fournisseurs_notice'] ?? null;
        unset($_SESSION['fournisseurs_notice']);
        $this->renderIndex($search, [], $error, $notice);
    }

    public function store(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $data = $this->formData($_POST);
        $error = $this->hasValidCsrfToken()
            ? $this->validate($data)
            : 'Votre session a expiré. Veuillez réessayer.';
        if ($error !== null) {
            $this->renderIndex('', $data, $error, null);
            return;
        }

        try {
            $this->db->beginTransaction();
            $id = $this->fournisseur->create($data);
            $this->journal->record(
                'creation',
                'fournisseur',
                $id,
                'Fournisseur « ' . $data['nom'] . ' » ajouté.'
            );
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($this->fournisseur->nameExists($data['nom'])) {
                $this->renderIndex('', $data, 'Un fournisseur porte déjà ce nom.', null);
                return;
            }

            error_log('Erreur création fournisseur : ' . $exception->getMessage());
            $this->renderIndex('', $data, 'Une erreur est survenue lors de la création du fournisseur.', null);
            return;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur création fournisseur : ' . $exception->getMessage());
            $this->renderIndex('', $data, 'Une erreur est survenue lors de la création du fournisseur.', null);
            return;
        }

        $_SESSION['fournisseurs_notice'] = 'Le fournisseur a été ajouté.';
        $this->app->redirect('/fournisseurs');
    }

    private function renderIndex(string $search, array $data, ?string $error, ?string $notice): void
    {
        $this->app->render('admin/fournisseurs/index', [
            'activePage' => 'fournisseurs',
            'pageTitle' => 'Fournisseurs',
            'breadcrumbs' => [['label' => 'Fournisseurs']],
            'csrfToken' => $this->csrfToken(),
            'search' => $search,
            'fournisseurs' => $this->fournisseur->getAll($search),
            'formData' => $data,
            'inputError' => $error,
            'notice' => $notice,
        ]);
    }

    private function formData(array $input): array
    {
        $data = [];
        foreach (['nom', 'telephone', 'email', 'adresse'] as $field) {
            $data[$field] = is_string($input[$field] ?? null) ? trim($input[$field]) : '';
        }

        return $data;
    }

    private function validate(array $data): ?string
    {
        if ($data['nom'] === '' || $this->characterLength($data['nom']) > 100) {
            return 'Le nom du fournisseur est obligatoire et ne doit pas dépasser 100 caractères.';
        }
        if (strlen($data['telephone']) > 40 || strlen($data['adresse']) > 500) {
            return 'Le téléphone est limité à 40 caractères et l’adresse à 500 caractères.';
        }
        if (
            strlen($data['email']) > 254
            || ($data['email'] !== '' && filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false)
        ) {
            return 'Veuillez saisir une adresse e-mail valide (254 caractères maximum).';
        }

        return null;
    }

    private function characterLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function requireAdmin(): bool
    {
        $this->startSession();
        if (!isset($_SESSION['auth_user']['id'])) {
            $this->app->redirect('/connexion');
            return false;
        }
        if (!in_array($_SESSION['auth_user']['role'] ?? '', ['admin', 'gestionnaire'], true)) {
            $_SESSION['auth_error'] = 'La gestion des fournisseurs est réservée aux administrateurs et aux gestionnaires.';
            $this->app->redirect('/dashboard');
            return false;
        }

        return true;
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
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
        $submitted = $_POST['csrf_token'] ?? '';
        $expected = $_SESSION['csrf_token'] ?? '';

        return is_string($submitted)
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $submitted);
    }
}
