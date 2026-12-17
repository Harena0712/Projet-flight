<?php

namespace app\api\v1;

use app\models\CommandeModel;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $db = \Flight::db();

        $modele = new CommandeModel($db);

        $liste = $modele->lister();

        \Reponse::ok($liste);
    }

    public static function lire(int $id): void
    {
        $db = \Flight::db();
        $modele = new CommandeModel($db);
        $commande = $modele->trouver($id);

        if ($commande === null) {
            \Reponse::erreur('Commande non trouvée', 404);
            return;
        }

        \Reponse::ok($commande);
    }

    //Post creer
    public static function creer(): void
    {
        $data = json_decode(\Flight::request()->getBody(), true);

        if (!is_array($data)) {
            \Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = CommandeModel::valider($data);
        if ($erreurs !== []) {
            \Reponse::erreur(self::formaterErreurs($erreurs), 400);
            return;
        }

        try {
            $db = \Flight::db();
            $modele = new CommandeModel($db);
            $id = $modele->creer($data);

            \Flight::response()->header(
                'Location',
                "/api/v1/commandes/$id"
            );

            \Reponse::ok([
                'message' => 'Commande creee avec succes',
                'id' => $id
            ], 201);
        } catch (InvalidArgumentException $e) {
            \Reponse::erreur($e->getMessage(), 400);
        }
    }

    // PUT : modifier une commande
    public static function modifier(int $id): void
    {
        $data = json_decode(\Flight::request()->getBody(), true);

        if (!is_array($data)) {
            \Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        try {
            $db = \Flight::db();

            $modele = new CommandeModel($db);

            $commande = $modele->trouver($id);

            if ($commande === null) {
                \Reponse::erreur('Commande non trouvée', 404);
                return;
            }

            $dataToValidate = array_merge($commande, $data);
            unset($dataToValidate['id']);
            $erreurs = CommandeModel::valider($dataToValidate);
            if ($erreurs !== []) {
                \Reponse::erreur(self::formaterErreurs($erreurs), 400);
                return;
            }
            if ($data === []) {
                \Reponse::erreur('Aucune donnée à modifier', 400);
                return;
            }

            $modele->modifier($id, $data);

            \Reponse::ok([
                'message' => 'Commande modifiee avec succes'
            ], 200);

        } catch (InvalidArgumentException $e) {
            \Reponse::erreur($e->getMessage(), 400);
        }
    }

    private static function formaterErreurs(array $erreurs): string
    {
        $messages = [];
        foreach ($erreurs as $champ => $message) {
            $messages[] = $champ . ' : ' . $message;
        }

        return implode('; ', $messages);
    }

    // DELETE : supprimer une commande
    public static function supprimer(int $id): void
    {
        $db = \Flight::db();

        $modele = new CommandeModel($db);

        $supprimee = $modele->supprimer($id);

        if (!$supprimee) {
            \Reponse::erreur('Commande non trouvée', 404);
            return;
        }

        \Flight::response()->status(204);
    }
}