<?php

namespace app\controllers;

use app\models\Categorie;
use app\models\Produit;
use flight\Engine;

class ProduitsController
{
    private Engine $app;
    private Produit $produitModel;
    private Categorie $categorieModel;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->produitModel = new Produit($app->db());
        $this->categorieModel = new Categorie($app->db());
    }

    public function index(): void
    {
        $this->startSession();
        $errors = [];

        $search = $_GET['search'] ?? '';
        if (!is_string($search)) {
            $search = '';
            $errors[] = 'La recherche saisie est invalide.';
        } else {
            $search = trim($search);
            if (strlen($search) > 100) {
                $search = substr($search, 0, 100);
                $errors[] = 'La recherche ne peut pas dépasser 100 caractères.';
            }
        }

        $categoryId = null;
        $categoryFilter = $_GET['categorie_id'] ?? '';
        if (!is_string($categoryFilter)) {
            $categoryFilter = '';
            $errors[] = 'Le filtre de catégorie est invalide.';
        } elseif ($categoryFilter !== '') {
            $validatedCategoryId = filter_var($categoryFilter, FILTER_VALIDATE_INT);
            if ($validatedCategoryId === false || $validatedCategoryId < 1) {
                $categoryFilter = '';
                $errors[] = 'Le filtre de catégorie est invalide.';
            } else {
                $categoryId = $validatedCategoryId;
            }
        }

        $stockStatus = $_GET['etat_stock'] ?? '';
        if (!is_string($stockStatus) || !in_array($stockStatus, ['', 'rupture', 'faible', 'disponible'], true)) {
            $stockStatus = '';
            $errors[] = 'Le filtre de stock est invalide.';
        }

        $sortOptions = ['id', 'nom', 'categorie', 'prix', 'quantite', 'seuil_minimum'];
        $sort = $_GET['sort'] ?? 'nom';
        if (!is_string($sort) || !in_array($sort, $sortOptions, true)) {
            $sort = 'nom';
            $errors[] = 'Le critère de tri est invalide.';
        }

        $direction = $_GET['direction'] ?? 'asc';
        if (!is_string($direction) || !in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
            $errors[] = 'Le sens du tri est invalide.';
        }

        $perPage = $_GET['per_page'] ?? '10';
        if (!is_string($perPage) || !in_array($perPage, ['10', '25', '50'], true)) {
            $perPage = '10';
            $errors[] = 'Le nombre de résultats par page est invalide.';
        }
        $perPage = (int) $perPage;

        $page = $_GET['page'] ?? '1';
        if (!is_string($page) || filter_var($page, FILTER_VALIDATE_INT) === false || (int) $page < 1) {
            $page = 1;
            $errors[] = 'Le numéro de page est invalide.';
        } else {
            $page = (int) $page;
        }

        $totalProducts = $this->produitModel->count($search, $categoryId, $stockStatus);
        $totalPages = max(1, (int) ceil($totalProducts / $perPage));
        $page = min($page, $totalPages);
        $products = $this->produitModel->getPagination(
            $perPage,
            ($page - 1) * $perPage,
            $search,
            $categoryId,
            $stockStatus,
            $sort,
            strtoupper($direction)
        );

        $queryState = [
            'search' => $search,
            'categorie_id' => $categoryFilter,
            'etat_stock' => $stockStatus,
            'sort' => $sort,
            'direction' => $direction,
            'per_page' => (string) $perPage,
            'page' => $page,
        ];
        $urlFor = static function (array $changes = []) use ($queryState): string {
            return '/produits?' . http_build_query(array_merge($queryState, $changes));
        };
        $sortUrl = static function (string $column) use ($urlFor, $sort, $direction): string {
            $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
            return $urlFor(['sort' => $column, 'direction' => $nextDirection, 'page' => 1]);
        };

        $pageItems = $this->pageItems($page, $totalPages);
        $this->app->render('admin/produits/index', [
            'products' => $products,
            'categories' => $this->activeCategories(),
            'search' => $search,
            'categoryFilter' => $categoryFilter,
            'stockStatus' => $stockStatus,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalProducts' => $totalProducts,
            'firstResult' => $totalProducts === 0 ? 0 : (($page - 1) * $perPage) + 1,
            'lastResult' => min($page * $perPage, $totalProducts),
            'pageItems' => $pageItems,
            'urlFor' => $urlFor,
            'sortUrl' => $sortUrl,
            'inputError' => $errors === [] ? null : implode(' ', $errors),
            'notice' => $_SESSION['product_notice'] ?? null,
            'csrfToken' => $this->csrfToken(),
            'breadcrumbs' => [['label' => 'Gestion des produits']],
        ]);
        unset($_SESSION['product_notice']);
    }

    public function create(): void
    {
        $this->renderForm(
            $this->emptyProduct(),
            'Ajouter un produit',
            '/produits',
            [['label' => 'Gestion des produits', 'url' => '/produits'], ['label' => 'Ajouter un produit']]
        );
    }

    public function store(): void
    {
        $this->startSession();
        $product = $this->productInput();
        if (!$this->hasValidCsrfToken()) {
            $error = 'Votre session a expiré. Veuillez réessayer.';
            $this->renderForm(
                $product,
                'Ajouter un produit',
                '/produits',
                [['label' => 'Gestion des produits', 'url' => '/produits'], ['label' => 'Ajouter un produit']],
                $error,
                403
            );
            return;
        }
        $error = $this->validateProduct($product);
        if ($error !== null) {
            $this->renderForm(
                $product,
                'Ajouter un produit',
                '/produits',
                [['label' => 'Gestion des produits', 'url' => '/produits'], ['label' => 'Ajouter un produit']],
                $error,
                422
            );
            return;
        }

        $id = $this->produitModel->create($this->persistableProduct($product));
        $_SESSION['product_notice'] = 'Le produit a été ajouté.';
        $this->app->redirect('/produits/' . $id);
    }

    public function show(string $id): void
    {
        $product = $this->findProduct($id);
        if ($product === null) {
            $this->renderNotFound('Ce produit n’existe pas ou a été supprimé.');
            return;
        }

        $this->app->render('admin/produits/show', [
            'product' => $product,
            'notice' => $_SESSION['product_notice'] ?? null,
            'breadcrumbs' => [
                ['label' => 'Gestion des produits', 'url' => '/produits'],
                ['label' => $product['nom']],
            ],
        ]);
        unset($_SESSION['product_notice']);
    }

    public function edit(string $id): void
    {
        $product = $this->findProduct($id);
        if ($product === null) {
            $this->renderNotFound('Ce produit n’existe pas ou a été supprimé.');
            return;
        }

        $this->renderForm(
            $product,
            'Modifier le produit',
            '/produits/' . (int) $id . '/modifier',
            [
                ['label' => 'Gestion des produits', 'url' => '/produits'],
                ['label' => $product['nom'], 'url' => '/produits/' . (int) $id],
                ['label' => 'Modifier'],
            ]
        );
    }

    public function update(string $id): void
    {
        $this->startSession();
        $existingProduct = $this->findProduct($id);
        if ($existingProduct === null) {
            $this->renderNotFound('Ce produit n’existe pas ou a été supprimé.');
            return;
        }

        $product = $this->productInput();
        $breadcrumbs = [
            ['label' => 'Gestion des produits', 'url' => '/produits'],
            ['label' => $existingProduct['nom'], 'url' => '/produits/' . (int) $id],
            ['label' => 'Modifier'],
        ];

        if (!$this->hasValidCsrfToken()) {
            $error = 'Votre session a expiré. Veuillez réessayer.';
            $this->renderForm($product, 'Modifier le produit', '/produits/' . (int) $id . '/modifier', $breadcrumbs, $error, 403);
            return;
        }
        $error = $this->validateProduct($product);
        if ($error !== null) {
            $this->renderForm($product, 'Modifier le produit', '/produits/' . (int) $id . '/modifier', $breadcrumbs, $error, 422);
            return;
        }

        $this->produitModel->update((int) $id, $this->persistableProduct($product));
        $_SESSION['product_notice'] = 'Le produit a été modifié.';
        $this->app->redirect('/produits/' . (int) $id);
    }

    private function renderForm(
        array $product,
        string $title,
        string $action,
        array $breadcrumbs,
        ?string $error = null,
        int $status = 200
    ): void {
        $this->startSession();
        if ($status !== 200) {
            $this->app->response()->status($status);
        }
        $this->app->render('admin/produits/form', [
            'product' => $product,
            'categories' => $this->activeCategories(),
            'title' => $title,
            'action' => $action,
            'error' => $error,
            'csrfToken' => $this->csrfToken(),
            'breadcrumbs' => $breadcrumbs,
        ]);
    }

    private function renderNotFound(string $message): void
    {
        $this->startSession();
        $this->app->response()->status(404);
        $this->app->render('admin/404/index', [
            'isAuthenticated' => isset($_SESSION['auth_user']['id']),
            'message' => $message,
        ]);
    }

    private function findProduct(string $id): ?array
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT);
        if ($validatedId === false || $validatedId < 1) {
            return null;
        }

        return $this->produitModel->getDetailsById($validatedId);
    }

    private function activeCategories(): array
    {
        $categories = array_values(array_filter(
            $this->categorieModel->getAll(),
            static fn (array $category): bool => empty($category['deleted_at'])
        ));
        usort($categories, static fn (array $a, array $b): int => strcasecmp($a['nom'], $b['nom']));

        return $categories;
    }

    private function productInput(): array
    {
        $input = [];
        $invalidField = false;
        foreach (['nom', 'description', 'categorie_id', 'prix', 'quantite', 'seuil_minimum'] as $field) {
            $value = $_POST[$field] ?? '';
            if (!is_string($value)) {
                $invalidField = true;
            }
            $input[$field] = is_string($value) ? trim($value) : '';
        }
        $input['_invalid_field'] = $invalidField;

        return $input;
    }

    private function validateProduct(array $product): ?string
    {
        if (!empty($product['_invalid_field'])) {
            return 'Veuillez vérifier le format des informations saisies.';
        }
        if ($product['nom'] === '' || strlen($product['nom']) > 150) {
            return 'Le nom du produit est obligatoire et ne doit pas dépasser 150 caractères.';
        }
        if (strlen($product['description']) > 2000) {
            return 'La description ne doit pas dépasser 2 000 caractères.';
        }

        $categoryId = filter_var($product['categorie_id'], FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId < 1) {
            return 'Veuillez choisir une catégorie valide.';
        }
        $category = $this->categorieModel->getById($categoryId);
        if ($category === null || !empty($category['deleted_at'])) {
            return 'La catégorie sélectionnée est introuvable.';
        }

        if (!is_numeric($product['prix']) || !is_finite((float) $product['prix']) || (float) $product['prix'] < 0) {
            return 'Le prix doit être un nombre positif ou nul.';
        }
        foreach (['quantite' => 'quantité', 'seuil_minimum' => 'seuil minimum'] as $field => $label) {
            $value = filter_var($product[$field], FILTER_VALIDATE_INT);
            if ($value === false || $value < 0) {
                return 'La ' . $label . ' doit être un entier positif ou nul.';
            }
        }

        return null;
    }

    private function persistableProduct(array $product): array
    {
        return [
            'nom' => $product['nom'],
            'description' => $product['description'],
            'categorie_id' => (int) $product['categorie_id'],
            'prix' => (float) $product['prix'],
            'quantite' => (int) $product['quantite'],
            'seuil_minimum' => (int) $product['seuil_minimum'],
        ];
    }

    private function emptyProduct(): array
    {
        return [
            'nom' => '',
            'description' => '',
            'categorie_id' => '',
            'prix' => '0',
            'quantite' => '0',
            'seuil_minimum' => '5',
        ];
    }

    private function pageItems(int $currentPage, int $totalPages): array
    {
        if ($totalPages <= 7) {
            return range(1, $totalPages);
        }

        if ($currentPage <= 4) {
            return array_merge(range(1, 5), ['ellipsis', $totalPages]);
        }
        if ($currentPage >= $totalPages - 3) {
            return array_merge([1, 'ellipsis'], range($totalPages - 4, $totalPages));
        }

        return [1, 'ellipsis', $currentPage - 1, $currentPage, $currentPage + 1, 'ellipsis', $totalPages];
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
