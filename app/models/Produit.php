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

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM produits WHERE id = :id'
        );

        return $stmt->execute([':id' => $id]);
    }

    public function update(int $id, array $data): bool
    {
        $fields = array_intersect_key(
            $data,
            array_flip(self::FILLABLE)
        );

        if ($fields === []) {
            return false;
        }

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
  
    public function getPagination(int $limit,int $offset,string $recherche = '', ?int $categorieId = null,string $etatStock = ''): array {
        $conditions = [];
        $params = [];

        // Recherche
        if ($recherche !== '') {
            if (is_numeric($recherche)) {
                $conditions[] = "(
                    id = :search_id
                    OR categorie_id = :search_categorie
                    OR prix = :search_prix
                    OR quantite = :search_quantite
                    OR seuil_minimum = :search_seuil
                    OR nom LIKE :search_nom
                    OR description LIKE :search_description
                )";

                $params[':search_id'] = $recherche;
                $params[':search_categorie'] = $recherche;
                $params[':search_prix'] = $recherche;
                $params[':search_quantite'] = $recherche;
                $params[':search_seuil'] = $recherche;
                $params[':search_nom'] = '%' . $recherche . '%';
                $params[':search_description'] = '%' . $recherche . '%';
            } else {
                $conditions[] = '(nom LIKE :search_nom OR description LIKE :search_description)';

                $params[':search_nom'] = '%' . $recherche . '%';
                $params[':search_description'] = '%' . $recherche . '%';
            }
        }

        // Filtre par catégorie
        if ($categorieId !== null) {
            $conditions[] = 'categorie_id = :categorie_id';
            $params[':categorie_id'] = $categorieId;
        }

        // Filtre par état du stock
        switch ($etatStock) {
            case 'rupture':
                $conditions[] = 'quantite = 0';
                break;

            case 'faible':
                $conditions[] = 'quantite > 0 AND quantite <= seuil_minimum';
                break;

            case 'disponible':
                $conditions[] = 'quantite > seuil_minimum';
                break;
        }

        $sql = 'SELECT * FROM produits';

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY id ASC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $type = ($key === ':categorie_id')
                ? PDO::PARAM_INT
                : PDO::PARAM_STR;

            $stmt->bindValue($key, $value, $type);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    
    public function count(string $recherche = '',?int $categorieId = null,string $etatStock = ''): int {
        $conditions = [];
        $params = [];

        // Recherche
        if ($recherche !== '') {
            if (is_numeric($recherche)) {
                $conditions[] = "(
                    id = :search_id
                    OR categorie_id = :search_categorie
                    OR prix = :search_prix
                    OR quantite = :search_quantite
                    OR seuil_minimum = :search_seuil
                    OR nom LIKE :search_nom
                    OR description LIKE :search_description
                )";

                $params[':search_id'] = $recherche;
                $params[':search_categorie'] = $recherche;
                $params[':search_prix'] = $recherche;
                $params[':search_quantite'] = $recherche;
                $params[':search_seuil'] = $recherche;
                $params[':search_nom'] = '%' . $recherche . '%';
                $params[':search_description'] = '%' . $recherche . '%';
            } else {
                $conditions[] = '(nom LIKE :search_nom OR description LIKE :search_description)';

                $params[':search_nom'] = '%' . $recherche . '%';
                $params[':search_description'] = '%' . $recherche . '%';
            }
        }

        // Filtre par catégorie
        if ($categorieId !== null) {
            $conditions[] = 'categorie_id = :categorie_id';
            $params[':categorie_id'] = $categorieId;
        }

        // Filtre par état du stock
        switch ($etatStock) {
            case 'rupture':
                $conditions[] = 'quantite = 0';
                break;

            case 'faible':
                $conditions[] = 'quantite > 0 AND quantite <= seuil_minimum';
                break;

            case 'disponible':
                $conditions[] = 'quantite > seuil_minimum';
                break;
        }

        $sql = 'SELECT COUNT(*) FROM produits';

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $type = ($key === ':categorie_id')
                ? PDO::PARAM_INT
                : PDO::PARAM_STR;

            $stmt->bindValue($key, $value, $type);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    //ajouter produit
    public function create(array $data): int
    {
        $sql = "INSERT INTO produits
                (nom, description, categorie_id, prix, quantite, seuil_minimum)
                VALUES
                (:nom, :description, :categorie_id, :prix, :quantite, :seuil_minimum)";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':nom' => $data['nom'],
            ':description' => $data['description'],
            ':categorie_id' => $data['categorie_id'],
            ':prix' => $data['prix'],
            ':quantite' => $data['quantite'],
            ':seuil_minimum' => $data['seuil_minimum']
        ]);

        return (int) $this->db->lastInsertId();
    }
}