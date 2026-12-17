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

    //Post creer
    public static function creer(): void
    {
        $data = json_decode(\Flight::request()->getBody(), true);

        if (!is_array($data)) {
            \Flight::json([
                'message' => 'Corps JSON invalide'
            ], 400);

            return;
        }

        try{
            $db = \Flight::db();

            $modele = new CommandeModel($db);

            $id = $modele->creer($data);

            \Flight::response()->header(
                'Location',
                "/api/v1/commandes/$id"
            );

            \Flight::json([
                'message' => 'Commande creee avec succes',
                'id' => $id
            ], 201);
        }catch (InvalidArgumentException $e) {
            \Flight::json([
                'message' => $e->getMessage()
            ], 400);
        }

    }

    // PUT : modifier une commande
    public static function modifier(int $id): void
    {
        $data = json_decode(\Flight::request()->getBody(), true);

        if (!is_array($data)) {
            \Flight::json([
                'message' => 'Corps JSON invalide'
            ], 400);

            return;
        }

        try {
            $db = \Flight::db();

            $modele = new CommandeModel($db);

            $commande = $modele->trouver($id);

            if ($commande === null) {
                \Flight::json([
                    'message' => 'Commande non trouvee'
                ], 404);

                return;
            }

            $modele->modifier($id, $data);

            \Flight::json([
                'message' => 'Commande modifiee avec succes'
            ], 200);

        } catch (InvalidArgumentException $e) {
            \Flight::json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    // DELETE : supprimer une commande
    public static function supprimer(int $id): void
    {
        $db = \Flight::db();

        $modele = new CommandeModel($db);

        $supprimee = $modele->supprimer($id);

        if (!$supprimee) {
            \Flight::json([
                'message' => 'Commande non trouvee'
            ], 404);

            return;
        }

        \Flight::response()->status(204);
    }
}