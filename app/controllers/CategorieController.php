<?php

namespace app\controllers;

use app\models\Produit;
use app\models\Categorie;
use app\models\JournalActivite;
use flight\Engine;
use PDO;
use PDOException;

class CategorieController{
    protected Engine $app;
    protected Produit $produit;
    protected Categorie $categorie;
    protected JournalActivite $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = \Flight::db();

        $this->produit = new Produit($db);
        $this->categorie = new Categorie($db);
        $this->journal = new JournalActivite($db);
    }


    private function verifierCsrf(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $token = $_POST['csrf_token'] ?? '';

        return (
            !empty($_SESSION['csrf_token']) &&
            is_string($token) &&
            hash_equals($_SESSION['csrf_token'], $token)
        );
    }
    public function showCategories(): void{

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->app->render('admin/stock/index');

    }

    public function index(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $inputError = null;
        $search = $_GET['search'] ?? '';
        if (!is_string($search)) {
            $search = '';
            $inputError = 'La recherche saisie est invalide.';
        } else {
            $search = trim($search);
            $searchLength = function_exists('mb_strlen')
                ? mb_strlen($search, 'UTF-8')
                : strlen($search);
            if ($searchLength > 100) {
                $search = function_exists('mb_substr')
                    ? mb_substr($search, 0, 100, 'UTF-8')
                    : substr($search, 0, 100);
                $inputError = 'La recherche ne peut pas dépasser 100 caractères.';
            }
        }

        $pageValue = $_GET['page'] ?? '1';
        if (!is_string($pageValue) || filter_var($pageValue, FILTER_VALIDATE_INT) === false || (int) $pageValue < 1) {
            $page = 1;
            $inputError = 'Le numéro de page est invalide.';
        } else {
            $page = (int) $pageValue;
        }

        $pagination = $this->categorie->getPaginated($search, $page, 10);
        $notice = $_SESSION['categories_notice'] ?? null;
        unset($_SESSION['categories_notice']);

        $this->app->render('admin/categories/index', [
            'categories' => $pagination['categories'],
            'search' => $search,
            'currentPage' => $pagination['currentPage'],
            'totalPages' => $pagination['totalPages'],
            'totalCategories' => $pagination['totalCategories'],
            'inputError' => $inputError,
            'notice' => $notice,
            'csrfToken' => $this->csrfToken(),
            'activePage' => 'categories',
            'pageTitle' => 'Catégories',
            'breadcrumbs' => [['label' => 'Catégories', 'url' => '/categories']],
        ]);
    }

    public function createCategory(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $this->renderCategoryForm(
            [],
            'Ajouter une catégorie',
            '/categories',
            null
        );
    }

    public function storeCategory(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $data = $this->categoryData($_POST);
        if (!$this->verifierCsrf()) {
            $this->renderCategoryForm(
                $data,
                'Ajouter une catégorie',
                '/categories',
                'Votre session a expiré. Veuillez réessayer.'
            );
            return;
        }

        $error = $this->validateCategoryData($data);
        if ($error !== null) {
            $this->renderCategoryForm($data, 'Ajouter une catégorie', '/categories', $error);
            return;
        }

        try {
            $db = \Flight::db();
            $db->beginTransaction();
            $categoryId = $this->categorie->create($data);
            $this->journal->record(
                'creation',
                'categorie',
                $categoryId,
                'Catégorie « ' . $data['nom'] . ' » créée.'
            );
            $db->commit();
        } catch (PDOException $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            if ($this->categorie->nameExists($data['nom'])) {
                $this->renderCategoryForm(
                    $data,
                    'Ajouter une catégorie',
                    '/categories',
                    'Une catégorie porte déjà ce nom.'
                );
                return;
            }

            error_log('ERREUR AJOUT CATÉGORIE : ' . $e->getMessage());
            $this->renderCategoryForm(
                $data,
                'Ajouter une catégorie',
                '/categories',
                'Une erreur est survenue lors de l’ajout de la catégorie.'
            );
            return;
        }

        $_SESSION['categories_notice'] = 'La catégorie a été ajoutée.';
        $this->app->redirect('/categories');
    }

    public function editCategory(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $categoryId = filter_var($id, FILTER_VALIDATE_INT);
        $category = $categoryId !== false && $categoryId > 0
            ? $this->categorie->getById($categoryId)
            : null;

        if ($category === null) {
            $this->renderCategoryNotFound();
            return;
        }

        $this->renderCategoryForm(
            $category,
            'Modifier une catégorie',
            '/categories/' . $categoryId,
            null,
            (int) $categoryId
        );
    }

    public function updateCategory(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $categoryId = filter_var($id, FILTER_VALIDATE_INT);
        $category = $categoryId !== false && $categoryId > 0
            ? $this->categorie->getById($categoryId)
            : null;
        if ($category === null) {
            $this->renderCategoryNotFound();
            return;
        }

        $data = $this->categoryData($_POST);
        if (!$this->verifierCsrf()) {
            $this->renderCategoryForm(
                $data,
                'Modifier une catégorie',
                '/categories/' . $categoryId,
                'Votre session a expiré. Veuillez réessayer.',
                (int) $categoryId
            );
            return;
        }

        $error = $this->validateCategoryData($data, (int) $categoryId);
        if ($error !== null) {
            $this->renderCategoryForm(
                $data,
                'Modifier une catégorie',
                '/categories/' . $categoryId,
                $error,
                (int) $categoryId
            );
            return;
        }

        try {
            $db = \Flight::db();
            $db->beginTransaction();
            if (!$this->categorie->update((int) $categoryId, $data)) {
                $db->rollBack();
                $this->renderCategoryNotFound();
                return;
            }
            $this->journal->record(
                'modification',
                'categorie',
                (int) $categoryId,
                'Catégorie « ' . $data['nom'] . ' » modifiée.'
            );
            $db->commit();
        } catch (PDOException $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            if ($this->categorie->nameExists($data['nom'], (int) $categoryId)) {
                $this->renderCategoryForm(
                    $data,
                    'Modifier une catégorie',
                    '/categories/' . $categoryId,
                    'Une catégorie porte déjà ce nom.',
                    (int) $categoryId
                );
                return;
            }

            error_log('ERREUR MODIFICATION CATÉGORIE : ' . $e->getMessage());
            $this->renderCategoryForm(
                $data,
                'Modifier une catégorie',
                '/categories/' . $categoryId,
                'Une erreur est survenue lors de la modification.',
                (int) $categoryId
            );
            return;
        }

        $_SESSION['categories_notice'] = 'Les modifications ont été enregistrées.';
        $this->app->redirect('/categories');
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
        if (($_SESSION['auth_user']['role'] ?? '') !== 'admin') {
            $_SESSION['auth_error'] = 'Cette page est réservée aux administrateurs.';
            $this->app->redirect('/dashboard');
            return false;
        }

        return true;
    }

    private function csrfToken(): string
    {
        $token = $_SESSION['csrf_token'] ?? null;
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $token;
        }

        return $token;
    }

    private function renderCategoryForm(
        array $category,
        string $title,
        string $action,
        ?string $error,
        ?int $categoryId = null
    ): void {
        $this->app->render('admin/categories/form', [
            'category' => $category,
            'title' => $title,
            'action' => $action,
            'error' => $error,
            'categoryId' => $categoryId,
            'csrfToken' => $this->csrfToken(),
            'activePage' => 'categories',
            'breadcrumbs' => [
                ['label' => 'Catégories', 'url' => '/categories'],
                ['label' => $title],
            ],
        ]);
    }

    private function categoryData(array $input): array
    {
        return [
            'nom' => is_string($input['nom'] ?? null) ? trim($input['nom']) : '',
            'description' => is_string($input['description'] ?? null) ? trim($input['description']) : '',
        ];
    }

    private function validateCategoryData(array $data, ?int $exceptId = null): ?string
    {
        if ($data['nom'] === '') {
            return 'Le nom de la catégorie est obligatoire.';
        }

        $nameLength = function_exists('mb_strlen')
            ? mb_strlen($data['nom'], 'UTF-8')
            : strlen($data['nom']);
        $descriptionLength = function_exists('mb_strlen')
            ? mb_strlen($data['description'], 'UTF-8')
            : strlen($data['description']);
        if ($nameLength > 100 || $descriptionLength > 1000) {
            return 'Le nom ne doit pas dépasser 100 caractères et la description 1 000 caractères.';
        }

        if ($this->categorie->nameExists($data['nom'], $exceptId)) {
            return 'Une catégorie porte déjà ce nom.';
        }

        return null;
    }

    private function renderCategoryNotFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('admin/404/index', [
            'isAuthenticated' => isset($_SESSION['auth_user']['id']),
            'message' => 'Cette catégorie est introuvable.',
        ]);
    }


    // public function listProduit(): void{
        
    //     //recuperation parametre pagination
    //     $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    //     $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;

    //     //validation
    //     $page = max(1, $page);
    //     $limit = max(1, min(100, $limit));

    //     //calcul offset
    //     $offset = ($page -1) * $limit;

    //     //recuperatio produits
    //     $produits = $this->produit->getPagination($limit, $offset);

    //     $total = $this->produit->count();

    //     $lastPage = (int) ceil($total / $limit);

    //     $this->app->json([
    //         'data' => $produits,
    //         'pagination' => [
    //             'page' => $page,
    //             'limit' => $limit,
    //             'total' => $total,
    //             'totalPages' => $lastPage
    //         ]
    //     ]);


    // }

    public function listProduit(): void
    {
        try {

            $page = max(1, (int) ($_GET['page'] ?? 1));
            $limit = max(1, min(100, (int) ($_GET['limit'] ?? 5)));

            $recherche = trim((string) ($_GET['recherche'] ?? ''));
            $recherche = mb_substr($recherche, 0, 100);

            // Catégorie sélectionnée
            $categorieId = null;
            $categorieParam = $_GET['categorie_id'] ?? '';

            if ($categorieParam !== '') {

                $categorieId = filter_var(
                    $categorieParam,
                    FILTER_VALIDATE_INT
                );

                if ($categorieId === false || $categorieId <= 0) {
                    $this->app->json([
                        'error' => 'Identifiant de catégorie invalide.'
                    ], 400);

                    return;
                }
            }

            $etatStock = trim((string)($_GET['etat_stock'] ?? ''));

            $etatsAutorises = ['', 'rupture', 'faible', 'disponible'];

            if (!in_array($etatStock, $etatsAutorises, true)) {
                $this->app->json([
                    'error' => 'État de stock invalide.'
                ], 400);
                return;
            }

            $offset = ($page - 1) * $limit;

            $produits = $this->produit->getPagination(
                $limit,
                $offset,
                $recherche,
                $categorieId,
                $etatStock
            );

            $total = $this->produit->count(
                $recherche,
                $categorieId,
                $etatStock
            );

            $this->app->json([
                'data' => $produits,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'totalPages' => (int) ceil($total / $limit)
                ]
            ]);

        } catch (\Throwable $e) {

            error_log('ERREUR API PRODUITS : ' . $e->getMessage());

            $this->app->json([
                'error' => 'Impossible de récupérer les produits.'
            ], 500);
        }
    }

    public function listCategories(): void
    {
        try {

            $categories = $this->categorie->getAll();

            $this->app->json([
                'data' => $categories
            ]);

        } catch (\Throwable $e) {

            error_log('ERREUR API CATEGORIES : ' . $e->getMessage());

            $this->app->json([
                'error' => 'Impossible de récupérer les catégories.'
            ], 500);
        }
    }


    public function createProduit(): void
    {
        try {

            // Vérification CSRF
        $token = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            $this->app->json([
                'success' => false,
                'message' => 'Jeton CSRF invalide. Actualisez la page.'
            ], 403);

            return;
        }

            $nom = trim($_POST['nom'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $categorieId = filter_var(
                $_POST['categorie_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $prix = $_POST['prix'] ?? '';
            $quantite = filter_var(
                $_POST['quantite'] ?? '',
                FILTER_VALIDATE_INT
            );
            $seuil = filter_var(
                $_POST['seuil_minimum'] ?? '',
                FILTER_VALIDATE_INT
            );

            if (
                $nom === '' ||
                $categorieId === false || $categorieId <= 0 ||
                !is_numeric($prix) || (float)$prix < 0 ||
                $quantite === false || $quantite < 0 ||
                $seuil === false || $seuil < 0
            ) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Veuillez vérifier les informations du produit.'
                ], 400);
                return;
            }

            // Vérifier que la catégorie existe
            if (!$this->categorie->getById($categorieId)) {
                $this->app->json([
                    'success' => false,
                    'message' => 'La catégorie sélectionnée est introuvable.'
                ], 400);
                return;
            }

            $db = \Flight::db();
            $db->beginTransaction();
            $id = $this->produit->create([
                'nom' => $nom,
                'description' => $description,
                'categorie_id' => $categorieId,
                'prix' => (float)$prix,
                'quantite' => $quantite,
                'seuil_minimum' => $seuil
            ]);
            $this->journal->record(
                'creation',
                'produit',
                $id,
                'Produit « ' . $nom . ' » créé.'
            );
            $db->commit();

            $this->app->json([
                'success' => true,
                'message' => 'Produit ajouté avec succès.',
                'id' => $id
            ], 201);

        } catch (\Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('ERREUR AJOUT PRODUIT : ' . $e->getMessage());

            $this->app->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de l’ajout du produit.'
            ], 500);
        }
    }


    //modifier un produit
    public function updateProduit(): void
    {
        try {
            if (!$this->verifierCsrf()) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Jeton CSRF invalide. Actualisez la page.'
                ], 403);
                return;
            }

            $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

            if ($id === false || $id <= 0) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Identifiant du produit invalide.'
                ], 400);
                return;
            }

            $nom = trim($_POST['nom'] ?? '');
            $description = trim($_POST['description'] ?? '');

            $categorieId = filter_var(
                $_POST['categorie_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $prix = $_POST['prix'] ?? '';

            $quantite = filter_var(
                $_POST['quantite'] ?? '',
                FILTER_VALIDATE_INT
            );

            $seuil = filter_var(
                $_POST['seuil_minimum'] ?? '',
                FILTER_VALIDATE_INT
            );

            if (
                $nom === '' ||
                $categorieId === false || $categorieId <= 0 ||
                !is_numeric($prix) || (float)$prix < 0 ||
                $quantite === false || $quantite < 0 ||
                $seuil === false || $seuil < 0
            ) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Veuillez vérifier les informations du produit.'
                ], 400);
                return;
            }

            if (!$this->categorie->getById($categorieId)) {
                $this->app->json([
                    'success' => false,
                    'message' => 'La catégorie sélectionnée est introuvable.'
                ], 400);
                return;
            }

            $db = \Flight::db();
            $db->beginTransaction();
            $modifie = $this->produit->update($id, [
                'nom' => $nom,
                'description' => $description,
                'categorie_id' => $categorieId,
                'prix' => (float)$prix,
                'quantite' => $quantite,
                'seuil_minimum' => $seuil
            ]);

            if (!$modifie) {
                $db->rollBack();
                $this->app->json([
                    'success' => false,
                    'message' => 'Impossible de modifier ce produit.'
                ], 404);
                return;
            }
            $this->journal->record(
                'modification',
                'produit',
                (int) $id,
                'Produit « ' . $nom . ' » modifié.'
            );
            $db->commit();

            $this->app->json([
                'success' => true,
                'message' => 'Produit modifié avec succès.'
            ]);

        } catch (\Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('ERREUR MODIFICATION PRODUIT : ' . $e->getMessage());

            $this->app->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification.'
            ], 500);
        }
    }


    //supprimer un produir
    
    public function deleteProduit(): void
    {
        try {
            if (!$this->verifierCsrf()) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Jeton CSRF invalide. Actualisez la page.'
                ], 403);
                return;
            }

            $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

            if ($id === false || $id <= 0) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Identifiant du produit invalide.'
                ], 400);
                return;
            }

            $product = $this->produit->getById((int) $id);
            if ($product === null) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Produit introuvable ou suppression impossible.'
                ], 404);
                return;
            }

            $db = \Flight::db();
            $db->beginTransaction();
            $supprime = $this->produit->delete((int) $id);

            if (!$supprime) {
                $db->rollBack();
            $deplace = $this->produit->moveToTrash($id);

            if (!$deplace) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Produit introuvable ou déjà présent dans la corbeille.'
                ], 404);
                return;
            }
            $this->journal->record(
                'suppression',
                'produit',
                (int) $id,
                'Produit « ' . $product['nom'] . ' » supprimé.'
            );
            $db->commit();

            $this->app->json([
                'success' => true,
                'message' => 'Produit déplacé dans la corbeille.'
            ]);

        } catch (\Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('ERREUR SUPPRESSION PRODUIT : ' . $e->getMessage());

            $this->app->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors du déplacement du produit.'
            ], 500);
        }
    }


    public function enregistrerMouvement(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        header('Content-Type: application/json; charset=utf-8');

        $repondre = function (string $message, int $status = 200, array $extra = []): void {
            http_response_code($status);
            echo json_encode(
                array_merge(['success' => $status < 400, 'message' => $message], $extra),
                JSON_UNESCAPED_UNICODE
            );
            exit;
        };

        // Vérifier la connexion
        if (empty($_SESSION['auth_user']['id'])) {
            $repondre('Authentification requise.', 401);
        }

        // Vérifier le jeton CSRF
        $csrf = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $csrf)
        ) {
            $repondre('Jeton CSRF invalide.', 403);
        }

        $produitId = filter_var($_POST['produit_id'] ?? null, FILTER_VALIDATE_INT);
        $type = $_POST['type'] ?? '';
        $quantite = filter_var($_POST['quantite'] ?? null, FILTER_VALIDATE_INT);
        $commentaire = trim($_POST['commentaire'] ?? '');

        if (!$produitId || $produitId <= 0) {
            $repondre('Produit invalide.', 422);
        }

        if (!in_array($type, ['entree', 'sortie'], true)) {
            $repondre('Type de mouvement invalide.', 422);
        }

        if (!$quantite || $quantite <= 0) {
            $repondre('La quantité doit être supérieure à zéro.', 422);
        }

        $utilisateurId = (int) $_SESSION['auth_user']['id'];
        $dateMouvement = date('Y-m-d H:i:s');

        $db = \Flight::db();

        try {
            $db->beginTransaction();

            // Récupérer le produit
            $stmt = $db->prepare(
                'SELECT id, quantite
                FROM produits
                WHERE id = :id AND deleted_at IS NULL'
            );

            $stmt->execute([':id' => $produitId]);
            $produit = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$produit) {
                $db->rollBack();
                $repondre('Produit introuvable.', 404);
            }

            $stockActuel = (int) $produit['quantite'];

            // Calculer le nouveau stock
            if ($type === 'entree') {
                $nouveauStock = $stockActuel + $quantite;
            } else {
                if ($quantite > $stockActuel) {
                    $db->rollBack();
                    $repondre('Stock insuffisant pour effectuer cette sortie.', 422);
                }

                $nouveauStock = $stockActuel - $quantite;
            }

            // Mettre à jour le stock
            $update = $db->prepare(
                'UPDATE produits
                SET quantite = :quantite, updated_at = :updated_at
                WHERE id = :id'
            );

            $update->execute([
                ':quantite' => $nouveauStock,
                ':updated_at' => $dateMouvement,
                ':id' => $produitId
            ]);

            // Enregistrer le mouvement
            $insert = $db->prepare(
                'INSERT INTO mouvements
                (produit_id, utilisateur_id, type, quantite, commentaire, date_mouvement, created_at)
                VALUES
                (:produit_id, :utilisateur_id, :type, :quantite, :commentaire, :date_mouvement, :created_at)'
            );

            $insert->execute([
                ':produit_id' => $produitId,
                ':utilisateur_id' => $utilisateurId,
                ':type' => $type,
                ':quantite' => $quantite,
                ':commentaire' => $commentaire !== '' ? $commentaire : null,
                ':date_mouvement' => $dateMouvement,
                ':created_at' => $dateMouvement
            ]);

            $mouvementId = (int) $db->lastInsertId();
            $this->journal->record(
                $type === 'entree' ? 'mouvement_entree' : 'mouvement_sortie',
                'mouvement',
                $mouvementId,
                ($type === 'entree' ? 'Entrée' : 'Sortie') . ' de ' . $quantite . ' unité(s) pour le produit « ' . $produit['nom'] . ' »'
                    . ($commentaire !== '' ? ' — ' . $commentaire : '')
            );

            $db->commit();

            $repondre('Mouvement enregistré avec succès.', 200, [
                'mouvement_id' => $mouvementId,
                'nouveau_stock' => $nouveauStock
            ]);

        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Erreur mouvement stock : ' . $e->getMessage());

            $repondre(
                'Erreur SQL : ' . $e->getMessage(),
                500
            );
        }
    }




    
    //Afficher les produits présents dans la corbeille.
    //GET /api/corbeille
    
    
    
    public function listCorbeille(): void
    {
        try {
            // Paramètres de pagination
            $page = max(1, (int) ($_GET['page'] ?? 1));

            $limit = (int) ($_GET['limit'] ?? 5);
            $allowedLimits = [5, 10, 20, 50];

            if (!in_array($limit, $allowedLimits, true)) {
                $limit = 5;
            }

            // Recherche
            $search = trim((string) ($_GET['search'] ?? ''));

            // Nombre total de produits supprimés
            $total = $this->produit->countTrashed($search);

            // Pagination
            $totalPages = (int) ceil($total / $limit);

            if ($totalPages > 0) {
                $page = min($page, $totalPages);
            } else {
                $page = 1;
            }

            $offset = ($page - 1) * $limit;

            // Récupération des produits
            $produits = $this->produit->getTrashedPagination(
                $limit,
                $offset,
                $search
            );

            // Réponse JSON
            \Flight::json([
                'success' => true,
                'data' => $produits,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'totalPages' => $totalPages
                ]
            ]);

        } catch (\Throwable $e) {

            error_log('ERREUR CORBEILLE : ' . $e->getMessage());
            error_log('FICHIER : ' . $e->getFile());
            error_log('LIGNE : ' . $e->getLine());

            \Flight::json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }




    
    //Restaurer un produit.
    //POST /api/corbeille/restaurer
    
    public function restaurerProduit(): void
    {
        try {
            if (!$this->verifierCsrf()) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Jeton CSRF invalide. Actualisez la page.'
                ], 403);
                return;
            }

            $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

            if ($id === false || $id <= 0) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Identifiant du produit invalide.'
                ], 400);
                return;
            }

            $restaure = $this->produit->restore($id);

            if (!$restaure) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Produit introuvable dans la corbeille.'
                ], 404);
                return;
            }

            $this->app->json([
                'success' => true,
                'message' => 'Produit restauré avec succès.'
            ]);

        } catch (\Throwable $e) {
            error_log('ERREUR RESTAURATION PRODUIT : ' . $e->getMessage());

            $this->app->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la restauration.'
            ], 500);
        }
    }

    
    //Supprimer définitivement un produit.
    //POST /api/corbeille/supprimer-definitivement
    
    public function supprimerDefinitivementProduit(): void
    {
        try {
            if (!$this->verifierCsrf()) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Jeton CSRF invalide. Actualisez la page.'
                ], 403);
                return;
            }

            $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

            if ($id === false || $id <= 0) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Identifiant du produit invalide.'
                ], 400);
                return;
            }

            $supprime = $this->produit->forceDelete($id);

            if (!$supprime) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Produit introuvable dans la corbeille.'
                ], 404);
                return;
            }

            $this->app->json([
                'success' => true,
                'message' => 'Produit et historique supprimés définitivement.'
            ]);

        } catch (\Throwable $e) {
            error_log('ERREUR SUPPRESSION DEFINITIVE : ' . $e->getMessage());

            $this->app->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression définitive.'
            ], 500);
        }
    }


    public function showCorbeille(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $this->app->render('admin/corbeille/index', [
            'csrfToken' => $this->csrfToken(),
            'activePage' => 'corbeille',
            'pageTitle' => 'Corbeille',
            'breadcrumbs' => [
                ['label' => 'Corbeille', 'url' => '/corbeille'],
            ],
        ]);
    }


}