<?php

namespace app\controllers;

use app\models\Produit;
use app\models\Categorie;

use flight\Engine;
use PDO;

class MouvementController{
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
    public function showMouvement(): void{

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->app->render('mouvements');

    }
}