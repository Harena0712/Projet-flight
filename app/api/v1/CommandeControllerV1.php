<?php

namespace app\api\v1;

use app\models\CommandeModel;
use flight\Engine;
use PDO;
use PDOException;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $db = \Flight::db();

        $modele = new CommandeModel($db);

        $liste = $modele->lister();

        \Flight::json($liste, 200);
    }

    public static function lire(int $id): void
    {
        // TODO : trouver la commande, répondre 200 avec l'objet
        $db = \Flight::db();

        $modele = new CommandeModel($db);

        $commande = $modele->trouver($id);


        //        ou 404 si elle n'existe pas (voir partie 3)

        if($commande === null){
            \Flight::json([
                'message' => 'Commande non trouvee'

            ], 404);

            return;
        }

        \Flight::json($commande);
    }
}