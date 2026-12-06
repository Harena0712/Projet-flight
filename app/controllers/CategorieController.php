<?php

namespace app\controllers;

use app\models\Produit;
use app\models\Categorie;

use flight\Engine;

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

    public function showCategories(): void{

       $this->app->render('stock');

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
}