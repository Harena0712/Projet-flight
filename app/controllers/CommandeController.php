<?php

namespace app\controllers;

use app\models\Commande;
use app\models\Fournisseur;
use app\models\JournalActivite;
use app\models\Mouvement;
use flight\Engine;
use PDO;
use Throwable;

class CommandeController
{
    private Engine $app;
    private PDO $db;
    private Commande $commande;
    private Fournisseur $fournisseur;
    private Mouvement $mouvement;
    private JournalActivite $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->db = $app->db();
        $this->commande = new Commande($this->db);
        $this->fournisseur = new Fournisseur($this->db);
        $this->mouvement = new Mouvement($this->db);
        $this->journal = new JournalActivite($this->db);
    }

    public function index(): void
    {
        $search = $_GET['search'] ?? '';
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
        if (!is_string($pageValue) || filter_var($pageValue, FILTER_VALIDATE_INT) === false || (int) $pageValue < 1) {
            $page = 1;
            $error = 'Le numéro de page est invalide.';
        } else {
            $page = (int) $pageValue;
        }

        $pagination = $this->commande->getPaginated($search, $page, 10);
        $this->app->render('admin/commandes/index', [
            'activePage' => 'commandes',
            'pageTitle' => 'Commandes reçues',
            'breadcrumbs' => [['label' => 'Commandes']],
            'commandes' => $pagination['commandes'],
            'search' => $search,
            'currentPage' => $pagination['currentPage'],
            'totalPages' => $pagination['totalPages'],
            'totalCommandes' => $pagination['totalCommandes'],
            'inputError' => $error,
        ]);
    }

    public function create(): void
    {
        $this->renderForm([
            'fournisseur' => '',
            'commentaire' => '',
            'lignes' => [['produit_id' => '', 'quantite' => '1', 'prix_unitaire' => '0.00']],
        ], null);
    }

    public function store(): void
    {
        $formData = $this->formData($_POST);
        if (!$this->hasValidCsrfToken()) {
            $this->renderForm($formData, 'Votre session a expiré. Veuillez réessayer.');
            return;
        }

        $validated = $this->validate($formData, $_POST['lignes'] ?? null);
        if (isset($validated['error'])) {
            $this->renderForm($formData, $validated['error']);
            return;
        }

        $userId = (int) ($_SESSION['auth_user']['id'] ?? 0);
        if ($userId < 1) {
            $this->app->redirect('/connexion');
            return;
        }

        try {
            $this->db->beginTransaction();
            $now = gmdate('Y-m-d H:i:s');
            $supplierId = $this->fournisseur->findOrCreateByName($formData['fournisseur']);
            $commandeId = $this->commande->createHeader(
                $supplierId,
                $userId,
                $formData['commentaire'],
                $now
            );
            $reference = 'CMD-' . str_pad((string) $commandeId, 6, '0', STR_PAD_LEFT);
            $this->commande->setReference($commandeId, $reference);

            foreach ($validated['lignes'] as $line) {
                $product = $this->commande->getActiveProduct($line['produit_id']);
                if ($product === null) {
                    throw new \DomainException('Un des produits sélectionnés est introuvable ou supprimé.');
                }

                $update = $this->db->prepare(
                    'UPDATE produits
                     SET quantite = quantite + :quantite, updated_at = :updated_at
                     WHERE id = :id AND deleted_at IS NULL AND quantite <= :stock_max'
                );
                $update->execute([
                    ':quantite' => $line['quantite'],
                    ':updated_at' => $now,
                    ':id' => $line['produit_id'],
                    ':stock_max' => PHP_INT_MAX - $line['quantite'],
                ]);
                if ($update->rowCount() !== 1) {
                    throw new \DomainException(
                        'La quantité ne peut pas être ajoutée au stock du produit « ' . $product['nom'] . ' ».'
                    );
                }

                $movementId = $this->mouvement->create([
                    'produit_id' => $line['produit_id'],
                    'utilisateur_id' => $userId,
                    'type' => 'entree',
                    'quantite' => $line['quantite'],
                    'commentaire' => $this->movementComment($reference, $formData),
                    'date_mouvement' => $now,
                    'created_at' => $now,
                ]);
                $this->commande->addLine(
                    $commandeId,
                    $line['produit_id'],
                    $product['nom'],
                    $line['quantite'],
                    $line['prix_unitaire'],
                    $movementId
                );
            }

            $this->journal->record(
                'commande_reception',
                'commande',
                $commandeId,
                'Commande ' . $reference . ' reçue du fournisseur « ' . $formData['fournisseur']
                    . ' » (' . count($validated['lignes']) . ' produit(s)).',
                null,
                $now
            );
            $this->db->commit();
        } catch (\DomainException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->renderForm($formData, $exception->getMessage());
            return;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur réception commande : ' . $exception->getMessage());
            $this->renderForm($formData, 'La commande n’a pas pu être enregistrée. Veuillez réessayer.');
            return;
        }

        $this->app->redirect('/commandes/' . $commandeId);
    }

    public function show(string $id): void
    {
        $commandeId = filter_var($id, FILTER_VALIDATE_INT);
        $commande = $commandeId !== false && $commandeId > 0
            ? $this->commande->getById((int) $commandeId)
            : null;
        if ($commande === null) {
            $this->app->response()->status(404);
            $this->app->render('admin/404/index', [
                'isAuthenticated' => isset($_SESSION['auth_user']['id']),
                'message' => 'Cette commande est introuvable.',
            ]);
            return;
        }

        $this->app->render('admin/commandes/show', [
            'activePage' => 'commandes',
            'pageTitle' => 'Détail de la commande',
            'breadcrumbs' => [
                ['label' => 'Commandes', 'url' => '/commandes'],
                ['label' => $commande['reference']],
            ],
            'commande' => $commande,
        ]);
    }

    private function renderForm(array $data, ?string $error): void
    {
        $this->app->render('admin/commandes/form', [
            'activePage' => 'commandes',
            'pageTitle' => 'Nouvelle commande',
            'breadcrumbs' => [
                ['label' => 'Commandes', 'url' => '/commandes'],
                ['label' => 'Nouvelle commande'],
            ],
            'csrfToken' => $this->csrfToken(),
            'formData' => $data,
            'produits' => $this->commande->getProducts(),
            'fournisseurs' => $this->fournisseur->getNames(),
            'inputError' => $error,
        ]);
    }

    private function formData(array $input): array
    {
        $lines = [];
        $postedLines = $input['lignes'] ?? [];
        if (is_array($postedLines)) {
            foreach (array_slice($postedLines, 0, 50, true) as $line) {
                if (!is_array($line)) {
                    continue;
                }
                $lines[] = [
                    'produit_id' => is_string($line['produit_id'] ?? null) ? $line['produit_id'] : '',
                    'quantite' => is_string($line['quantite'] ?? null) ? $line['quantite'] : '1',
                    'prix_unitaire' => is_string($line['prix_unitaire'] ?? null) ? $line['prix_unitaire'] : '',
                ];
            }
        }
        if ($lines === []) {
            $lines[] = ['produit_id' => '', 'quantite' => '1', 'prix_unitaire' => '0.00'];
        }

        return [
            'fournisseur' => is_string($input['fournisseur'] ?? null) ? trim($input['fournisseur']) : '',
            'commentaire' => is_string($input['commentaire'] ?? null) ? trim($input['commentaire']) : '',
            'lignes' => $lines,
        ];
    }

    private function validate(array $data, $postedLines): array
    {
        if ($data['fournisseur'] === '' || $this->characterLength($data['fournisseur']) > 100) {
            return ['error' => 'Le fournisseur est obligatoire et ne doit pas dépasser 100 caractères.'];
        }
        if (strlen($data['commentaire']) > 1000) {
            return ['error' => 'Le commentaire ne doit pas dépasser 1 000 caractères.'];
        }
        if (!is_array($postedLines) || $postedLines === [] || count($postedLines) > 50) {
            return ['error' => 'La commande doit contenir entre 1 et 50 lignes de produits.'];
        }

        $lines = [];
        foreach ($postedLines as $line) {
            if (!is_array($line)) {
                return ['error' => 'Une ligne de commande est invalide.'];
            }
            $productIdValue = $line['produit_id'] ?? null;
            $quantityValue = $line['quantite'] ?? null;
            $unitPriceValue = $line['prix_unitaire'] ?? null;
            if (
                (!is_string($productIdValue) && !is_int($productIdValue))
                || (!is_string($quantityValue) && !is_int($quantityValue))
                || !is_string($unitPriceValue)
            ) {
                return ['error' => 'Chaque ligne doit contenir un produit, une quantité et un prix unitaire valides.'];
            }
            $productId = filter_var($productIdValue, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            $quantity = filter_var($quantityValue, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            if ($productId === false || $quantity === false) {
                return ['error' => 'Chaque ligne doit avoir un produit et une quantité entière supérieure à zéro.'];
            }
            $unitPrice = str_replace(',', '.', trim($unitPriceValue));
            if (!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $unitPrice)) {
                return ['error' => 'Le prix unitaire doit être positif ou nul et comporter au plus deux décimales.'];
            }
            $unitPrice = number_format((float) $unitPrice, 2, '.', '');
            $lines[] = [
                'produit_id' => (int) $productId,
                'quantite' => (int) $quantity,
                'prix_unitaire' => $unitPrice,
            ];
        }

        return ['lignes' => $lines];
    }

    private function characterLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function movementComment(string $reference, array $data): string
    {
        $comment = 'Réception ' . $reference . ' — fournisseur : ' . $data['fournisseur'];
        if ($data['commentaire'] !== '') {
            $comment .= ' — ' . $data['commentaire'];
        }

        return $comment;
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
