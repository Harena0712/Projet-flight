<?php

namespace app\controllers;

use app\models\Produit;

use flight\Engine;

class CategorieController{
    protected Engine $app;
    protected Produit $produit;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = \Flight::db();

        $this->produit = new Produit($db);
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

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 5)));

        $offset = ($page - 1) * $limit;

        // Vérifier la connexion
        error_log("API PRODUITS : début");

        // Récupération
        $produits = $this->produit->getPagination($limit, $offset);

        error_log("Produits récupérés : " . count($produits));

        $total = $this->produit->count();

        error_log("Total produits : " . $total);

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

        error_log("ERREUR API PRODUITS : " . $e->getMessage());

        $this->app->json([
            'error' => $e->getMessage()
        ], 500);
    }
}
}