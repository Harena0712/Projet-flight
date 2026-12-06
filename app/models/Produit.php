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
    
    public function getPagination(int $limit,int $offset,string $recherche = ''): array {

        $sql = 'SELECT * FROM produits';
        $params = [];

        if ($recherche !== '') {

            // Recherche numérique : correspondance exacte
            if (is_numeric($recherche)) {

                $sql .= '
                    WHERE id = :id
                    OR categorie_id = :categorie
                    OR prix = :prix
                    OR quantite = :quantite
                    OR seuil_minimum = :seuil
                    OR nom LIKE :nom
                    OR description LIKE :description
                ';

                $mot = '%' . $recherche . '%';

                $params = [
                    ':id' => $recherche,
                    ':categorie' => $recherche,
                    ':prix' => $recherche,
                    ':quantite' => $recherche,
                    ':seuil' => $recherche,
                    ':nom' => $mot,
                    ':description' => $mot
                ];

            } else {

                // Recherche textuelle partielle
                $sql .= '
                    WHERE nom LIKE :nom
                    OR description LIKE :description
                ';

                $mot = '%' . $recherche . '%';

                $params = [
                    ':nom' => $mot,
                    ':description' => $mot
                ];
            }
        }

        $sql .= ' ORDER BY id ASC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    
    //Compter les résultats de la recherche globale
 
    public function count(string $recherche = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM produits';
        $params = [];

        if ($recherche !== '') {

            if (is_numeric($recherche)) {

                $sql .= '
                    WHERE id = :id
                    OR categorie_id = :categorie
                    OR prix = :prix
                    OR quantite = :quantite
                    OR seuil_minimum = :seuil
                    OR nom LIKE :nom
                    OR description LIKE :description
                ';

                $mot = '%' . $recherche . '%';

                $params = [
                    ':id' => $recherche,
                    ':categorie' => $recherche,
                    ':prix' => $recherche,
                    ':quantite' => $recherche,
                    ':seuil' => $recherche,
                    ':nom' => $mot,
                    ':description' => $mot
                ];

            } else {

                $sql .= '
                    WHERE nom LIKE :nom
                    OR description LIKE :description
                ';

                $mot = '%' . $recherche . '%';

                $params = [
                    ':nom' => $mot,
                    ':description' => $mot
                ];
            }
        }

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }
}