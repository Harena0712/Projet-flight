<?php

namespace app\controllers;

use app\models\Produit;
use app\models\Categorie;

use flight\Engine;
use PDO;

class CategorieController{
    protected Engine $app;
    protected Produit $produit;
    protected Categorie $categorie;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = \Flight::db();

        $this->produit = new Produit($db);
        $this->categorie = new Categorie($db);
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

            $id = $this->produit->create([
                'nom' => $nom,
                'description' => $description,
                'categorie_id' => $categorieId,
                'prix' => (float)$prix,
                'quantite' => $quantite,
                'seuil_minimum' => $seuil
            ]);

            $this->app->json([
                'success' => true,
                'message' => 'Produit ajouté avec succès.',
                'id' => $id
            ], 201);

        } catch (\Throwable $e) {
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

            $modifie = $this->produit->update($id, [
                'nom' => $nom,
                'description' => $description,
                'categorie_id' => $categorieId,
                'prix' => (float)$prix,
                'quantite' => $quantite,
                'seuil_minimum' => $seuil
            ]);

            if (!$modifie) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Impossible de modifier ce produit.'
                ], 404);
                return;
            }

            $this->app->json([
                'success' => true,
                'message' => 'Produit modifié avec succès.'
            ]);

        } catch (\Throwable $e) {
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

            $supprime = $this->produit->delete($id);

            if (!$supprime) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Produit introuvable ou suppression impossible.'
                ], 404);
                return;
            }

            $this->app->json([
                'success' => true,
                'message' => 'Produit supprimé avec succès.'
            ]);

        } catch (\Throwable $e) {
            error_log('ERREUR SUPPRESSION PRODUIT : ' . $e->getMessage());

            $this->app->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression.'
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
}