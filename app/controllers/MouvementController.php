<?php

namespace app\controllers;

use app\models\Produit;
use app\models\Categorie;
use flight\Engine;
use PDO;
use Throwable;

class MouvementController
{
    protected Engine $app;
    protected Produit $produit;
    protected Categorie $categorie;
    protected PDO $db;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->db = \Flight::db();

        $this->produit = new Produit($this->db);
        $this->categorie = new Categorie($this->db);
    }

    
    //Vérifier que l'utilisateur est connecté.
    
    private function utilisateurConnecte(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return !empty($_SESSION['auth_user']['id']);
    }

   
    //Vérifier le token CSRF.
   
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

   
    //Afficher la page des mouvements.
    
    public function showMouvement(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['auth_user']['id'])) {
            $this->app->redirect('/login');
            return;
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->app->render('admin/mouvements/index', [
            'csrf_token' => $_SESSION['csrf_token']
        ]);
    }

   
    //Enregistrer une entrée ou une sortie de stock.
   
    public function enregistrerMouvement(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->utilisateurConnecte()) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Authentification requise.'
            ]);
            return;
        }

        if (!$this->verifierCsrf()) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Token CSRF invalide.'
            ]);
            return;
        }

        $produitId = filter_var(
            $_POST['produit_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $type = $_POST['type'] ?? '';
        $quantite = filter_var(
            $_POST['quantite'] ?? null,
            FILTER_VALIDATE_INT
        );

        $commentaire = trim($_POST['commentaire'] ?? '');

        if (!$produitId || $produitId < 1) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'message' => 'Produit invalide.'
            ]);
            return;
        }

        if (!in_array($type, ['entree', 'sortie'], true)) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'message' => 'Type de mouvement invalide.'
            ]);
            return;
        }

        if ($quantite === false || $quantite < 1) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'message' => 'La quantité doit être supérieure à zéro.'
            ]);
            return;
        }

        try {
            $this->db->beginTransaction();

            // Récupérer et verrouiller logiquement le produit pendant la transaction.
            $stmt = $this->db->prepare("
                SELECT id, nom, quantite
                FROM produits
                WHERE id = :id
                AND deleted_at IS NULL
            ");

            $stmt->execute([':id' => $produitId]);
            $produit = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$produit) {
                throw new \RuntimeException('Produit introuvable.');
            }

            $stockActuel = (int) $produit['quantite'];

            if ($type === 'entree') {
                $nouveauStock = $stockActuel + $quantite;
            } else {
                if ($stockActuel < $quantite) {
                    throw new \RuntimeException(
                        'Stock insuffisant. Stock disponible : ' . $stockActuel
                    );
                }

                $nouveauStock = $stockActuel - $quantite;
            }

            // Mettre à jour le stock du produit.
            $update = $this->db->prepare("
                UPDATE produits
                SET quantite = :quantite,
                    updated_at = :updated_at
                WHERE id = :id
            ");

            $dateMouvement = date('Y-m-d H:i:s');

            $update->execute([
                ':quantite' => $nouveauStock,
                ':updated_at' => $dateMouvement,
                ':id' => $produitId
            ]);

            // Enregistrer le mouvement sans colonne balance.
            $insert = $this->db->prepare("
                INSERT INTO mouvements (
                    produit_id,
                    utilisateur_id,
                    type,
                    quantite,
                    commentaire,
                    date_mouvement,
                    created_at
                )
                VALUES (
                    :produit_id,
                    :utilisateur_id,
                    :type,
                    :quantite,
                    :commentaire,
                    :date_mouvement,
                    :created_at
                )
            ");

            $insert->execute([
                ':produit_id' => $produitId,
                ':utilisateur_id' => (int) $_SESSION['auth_user']['id'],
                ':type' => $type,
                ':quantite' => $quantite,
                ':commentaire' => $commentaire !== '' ? $commentaire : null,
                ':date_mouvement' => $dateMouvement,
                ':created_at' => $dateMouvement
            ]);

            $mouvementId = (int) $this->db->lastInsertId();

            $this->db->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Mouvement enregistré avec succès.',
                'mouvement_id' => $mouvementId,
                'nouveau_stock' => $nouveauStock
            ], JSON_UNESCAPED_UNICODE);

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('Erreur mouvement : ' . $e->getMessage());

            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    
    //Récupérer l'historique avec recherche, filtre et pagination.
    //Le reste est calculé, il n'est pas enregistré en base.
     
    public function listMouvements(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->utilisateurConnecte()) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Authentification requise.'
            ]);
            return;
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int) ($_GET['limit'] ?? 5)));
        $offset = ($page - 1) * $limit;

        $recherche = trim($_GET['recherche'] ?? '');
        $type = $_GET['type'] ?? '';

        $conditions = [];
        $params = [];

        if ($recherche !== '') {
            $valeur = '%' . $recherche . '%';

            $conditions[] = "(
                p.nom LIKE :r1
                OR m.type LIKE :r2
                OR CAST(m.quantite AS TEXT) LIKE :r3
                OR CAST(m.id AS TEXT) LIKE :r4
            )";

            $params[':r1'] = $valeur;
            $params[':r2'] = $valeur;
            $params[':r3'] = $valeur;
            $params[':r4'] = $valeur;
        }

        if (in_array($type, ['entree', 'sortie'], true)) {
            $conditions[] = 'm.type = :type';
            $params[':type'] = $type;
        }

        $where = $conditions
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '';

        try {
            // Compter les mouvements correspondant aux filtres.
            $sqlCount = "
                SELECT COUNT(*)
                FROM mouvements m
                INNER JOIN produits p ON p.id = m.produit_id
                $where
            ";

            $stmtCount = $this->db->prepare($sqlCount);
            $stmtCount->execute($params);

            $total = (int) $stmtCount->fetchColumn();
            $totalPages = (int) ceil($total / $limit);

            // Calculer le reste après chaque mouvement.
            $sql = "
                SELECT
                    m.id,
                    m.produit_id,
                    m.type,
                    m.quantite,
                    m.commentaire,
                    m.date_mouvement,
                    p.nom AS produit_nom,

                    (
                        p.quantite - COALESCE(
                            (
                                SELECT SUM(
                                    CASE
                                        WHEN futur.type = 'entree'
                                            THEN futur.quantite
                                        ELSE -futur.quantite
                                    END
                                )
                                FROM mouvements futur
                                WHERE futur.produit_id = m.produit_id
                                AND (
                                    futur.date_mouvement > m.date_mouvement
                                    OR (
                                        futur.date_mouvement = m.date_mouvement
                                        AND futur.id > m.id
                                    )
                                )
                            ),
                            0
                        )
                    ) AS reste

                FROM mouvements m
                INNER JOIN produits p ON p.id = m.produit_id

                $where

                ORDER BY m.date_mouvement DESC, m.id DESC

                LIMIT :limit OFFSET :offset
            ";

            $stmt = $this->db->prepare($sql);

            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }

            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

            $stmt->execute();

            $mouvements = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'data' => $mouvements,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'totalPages' => $totalPages
                ]
            ], JSON_UNESCAPED_UNICODE);

        } catch (Throwable $e) {
            error_log('Erreur liste mouvements : ' . $e->getMessage());

            http_response_code(500);

            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors du chargement des mouvements.'
            ]);
        }
    }
}