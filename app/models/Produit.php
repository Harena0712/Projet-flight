<?php

namespace app\models;

use PDO;

class Produit
{
    private PDO $db;

    private const FILLABLE = [
        'nom',
        'description',
        'categorie_id',
        'prix',
        'quantite',
        'seuil_minimum',
        'deleted_at',
        'created_at',
        'updated_at',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM produits WHERE id = :id'
        );

        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT * FROM produits ORDER BY id DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // public function delete(int $id): bool
    // {
    //     $stmt = $this->db->prepare(
    //         'DELETE FROM produits WHERE id = :id'
    //     );

    //     return $stmt->execute([':id' => $id]);
    // }

    public function update(int $id, array $data): bool
    {
        $fields = array_intersect_key(
            $data,
            array_flip(self::FILLABLE)
        );

        if ($fields === []) {
            return false;
        }
        $fields['updated_at'] = gmdate('Y-m-d H:i:s');

        $set = [];
        $params = [':id' => $id];

        foreach ($fields as $column => $value) {
            $set[] = $column . ' = :' . $column;
            $params[':' . $column] = $value;
        }

        $stmt = $this->db->prepare(
            'UPDATE produits SET ' . implode(', ', $set) . ' WHERE id = :id'
        );

        return $stmt->execute($params);
    }

   
    //Recherche globale + pagination
  
    public function getPagination(
        int $limit,
        int $offset,
        string $recherche = '',
        ?int $categorieId = null,
        string $etatStock = '',
        string $sort = 'id',
        string $direction = 'ASC'
    ): array {
        [$conditions, $params] = $this->buildFilters($recherche, $categorieId, $etatStock);
        $sortColumns = [
            'id' => 'p.id',
            'nom' => 'p.nom',
            'categorie' => 'c.nom',
            'prix' => 'p.prix',
            'quantite' => 'p.quantite',
            'seuil_minimum' => 'p.seuil_minimum',
        ];
        $sortColumn = $sortColumns[$sort] ?? $sortColumns['id'];
        $sortDirection = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $sql = 'SELECT p.*, c.nom AS categorie_nom,
                       MAX(0, p.quantite - COALESCE((
                           SELECT SUM(cl.quantite)
                           FROM commande_client_lignes AS cl
                           INNER JOIN commandes_clients AS cc ON cc.id = cl.commande_client_id
                           WHERE cl.produit_id = p.id AND cc.statut IN (\'en_attente\', \'assignee\', \'en_preparation\')
                       ), 0)) AS quantite_disponible
                FROM produits p
                LEFT JOIN categories c ON c.id = p.categorie_id
                WHERE p.deleted_at IS NULL';
        if ($conditions !== []) {
            $sql .= ' AND ' . implode(' AND ', $conditions);
        }
        $sql .= " ORDER BY {$sortColumn} {$sortDirection}, p.id ASC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, $key === ':categorie_id' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(string $recherche = '', ?int $categorieId = null, string $etatStock = ''): int
    {
        [$conditions, $params] = $this->buildFilters($recherche, $categorieId, $etatStock);
        $sql = 'SELECT COUNT(*) FROM produits p WHERE p.deleted_at IS NULL';
        if ($conditions !== []) {
            $sql .= ' AND ' . implode(' AND ', $conditions);
        }

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, $key === ':categorie_id' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function getDetailsById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.nom AS categorie_nom,
                    MAX(0, p.quantite - COALESCE((
                        SELECT SUM(cl.quantite)
                        FROM commande_client_lignes AS cl
                        INNER JOIN commandes_clients AS cc ON cc.id = cl.commande_client_id
                        WHERE cl.produit_id = p.id AND cc.statut IN (\'en_attente\', \'assignee\', \'en_preparation\')
                    ), 0)) AS quantite_disponible
             FROM produits p
             LEFT JOIN categories c ON c.id = p.categorie_id
             WHERE p.id = :id AND p.deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function buildFilters(string $recherche, ?int $categorieId, string $etatStock): array
    {
        $conditions = [];
        $params = [];

        if ($recherche !== '') {
            if (is_numeric($recherche)) {
                $conditions[] = "(
                    p.id = :search_id
                    OR p.categorie_id = :search_categorie
                    OR p.prix = :search_prix
                    OR p.quantite = :search_quantite
                    OR p.seuil_minimum = :search_seuil
                    OR p.nom LIKE :search_nom
                    OR p.description LIKE :search_description
                )";

                $params[':search_id'] = $recherche;
                $params[':search_categorie'] = $recherche;
                $params[':search_prix'] = $recherche;
                $params[':search_quantite'] = $recherche;
                $params[':search_seuil'] = $recherche;
                $params[':search_nom'] = '%' . $recherche . '%';
                $params[':search_description'] = '%' . $recherche . '%';
            } else {
                $conditions[] = '(p.nom LIKE :search_nom OR p.description LIKE :search_description)';

                $params[':search_nom'] = '%' . $recherche . '%';
                $params[':search_description'] = '%' . $recherche . '%';
            }
        }

        if ($categorieId !== null) {
            $conditions[] = 'p.categorie_id = :categorie_id';
            $params[':categorie_id'] = $categorieId;
        }

        switch ($etatStock) {
            case 'rupture':
                $conditions[] = 'p.quantite = 0';
                break;

            case 'faible':
                $conditions[] = 'p.quantite > 0 AND p.quantite <= p.seuil_minimum';
                break;

            case 'disponible':
                $conditions[] = 'p.quantite > p.seuil_minimum';
                break;
        }

        return [$conditions, $params];
    }

    //ajouter produit
    public function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $sql = "INSERT INTO produits
                (nom, description, categorie_id, prix, quantite, seuil_minimum, created_at, updated_at)
                VALUES
                (:nom, :description, :categorie_id, :prix, :quantite, :seuil_minimum, :created_at, :updated_at)";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':nom' => $data['nom'],
            ':description' => $data['description'],
            ':categorie_id' => $data['categorie_id'],
            ':prix' => $data['prix'],
            ':quantite' => $data['quantite'],
            ':seuil_minimum' => $data['seuil_minimum'],
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return (int) $this->db->lastInsertId();
    }




    
    //Déplacer un produit dans la corbeille.
    
    public function moveToTrash(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE produits
            SET deleted_at = :deleted_at,
                updated_at = :updated_at
            WHERE id = :id
            AND deleted_at IS NULL'
        );

        $now = gmdate('Y-m-d H:i:s');

        $stmt->execute([
            ':deleted_at' => $now,
            ':updated_at' => $now,
            ':id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    
    //Récupérer les produits dans la corbeille.
    
    public function getTrashed(): array
    {
        $stmt = $this->db->query(
            'SELECT p.*, c.nom AS categorie_nom
            FROM produits p
            LEFT JOIN categories c ON c.id = p.categorie_id
            WHERE p.deleted_at IS NOT NULL
            ORDER BY p.deleted_at DESC, p.id DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    
    //Restaurer un produit.
    
    public function restore(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE produits
            SET deleted_at = NULL,
                updated_at = :updated_at
            WHERE id = :id
            AND deleted_at IS NOT NULL'
        );

        $stmt->execute([
            ':updated_at' => gmdate('Y-m-d H:i:s'),
            ':id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    
    //Supprimer définitivement un produit et son historique.
    
    public function forceDelete(int $id): bool
    {
        try {
            $this->db->beginTransaction();

            // Vérifier que le produit est bien dans la corbeille.
            $check = $this->db->prepare(
                'SELECT id FROM produits
                WHERE id = :id AND deleted_at IS NOT NULL'
            );

            $check->execute([':id' => $id]);

            if (!$check->fetch(PDO::FETCH_ASSOC)) {
                $this->db->rollBack();
                return false;
            }

            // Les mouvements empêchent la suppression à cause de la clé étrangère.
            $deleteMovements = $this->db->prepare(
                'DELETE FROM mouvements WHERE produit_id = :id'
            );

            $deleteMovements->execute([':id' => $id]);

            // Suppression définitive du produit.
            $deleteProduct = $this->db->prepare(
                'DELETE FROM produits
                WHERE id = :id AND deleted_at IS NOT NULL'
            );

            $deleteProduct->execute([':id' => $id]);

            $deleted = $deleteProduct->rowCount() > 0;

            $this->db->commit();

            return $deleted;

        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }



    
    //Récupérer les produits supprimés avec recherche et pagination.
    
    
    public function getTrashedPagination(
        int $limit,
        int $offset,
        string $search = ''
    ): array {
        $sql = "
            SELECT p.*, c.nom AS categorie_nom
            FROM produits p
            LEFT JOIN categories c ON c.id = p.categorie_id
            WHERE p.deleted_at IS NOT NULL
        ";

        $params = [];

        if ($search !== '') {
            $sql .= "
                AND (
                    CAST(p.id AS TEXT) LIKE :id
                    OR CAST(p.nom AS TEXT) LIKE :nom
                    OR CAST(p.description AS TEXT) LIKE :description
                    OR CAST(c.nom AS TEXT) LIKE :categorie
                    OR CAST(p.prix AS TEXT) LIKE :prix
                    OR CAST(p.quantite AS TEXT) LIKE :quantite
                    OR CAST(p.seuil_minimum AS TEXT) LIKE :seuil
                )
            ";

            $term = '%' . $search . '%';

            $params = [
                ':id' => $term,
                ':nom' => $term,
                ':description' => $term,
                ':categorie' => $term,
                ':prix' => $term,
                ':quantite' => $term,
                ':seuil' => $term
            ];
        }

        $sql .= "
            ORDER BY p.deleted_at DESC, p.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    
    //Compter les produits supprimés selon la recherche.
    
    
    public function countTrashed(string $search = ''): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM produits p
            LEFT JOIN categories c ON c.id = p.categorie_id
            WHERE p.deleted_at IS NOT NULL
        ";

        $params = [];

        if ($search !== '') {
            $sql .= "
                AND (
                    CAST(p.id AS TEXT) LIKE :id
                    OR CAST(p.nom AS TEXT) LIKE :nom
                    OR CAST(p.description AS TEXT) LIKE :description
                    OR CAST(c.nom AS TEXT) LIKE :categorie
                    OR CAST(p.prix AS TEXT) LIKE :prix
                    OR CAST(p.quantite AS TEXT) LIKE :quantite
                    OR CAST(p.seuil_minimum AS TEXT) LIKE :seuil
                )
            ";

            $term = '%' . $search . '%';

            $params = [
                ':id' => $term,
                ':nom' => $term,
                ':description' => $term,
                ':categorie' => $term,
                ':prix' => $term,
                ':quantite' => $term,
                ':seuil' => $term
            ];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }


}