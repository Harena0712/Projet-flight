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
        $stmt = $this->db->prepare('SELECT * FROM produits WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM produits ORDER BY id DESC');

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM produits WHERE id = :id');

        return $stmt->execute([':id' => $id]);
    }

    public function update(int $id, array $data): bool
    {
        $fields = array_intersect_key($data, array_flip(self::FILLABLE));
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

    public function getPagination(int $limit, int $offset): array{
        $stmt = $this->db->prepare('SELECT * FROM produits ORDER BY id ASC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(): int{
       $stmt = $this->db->query(
        'SELECT COUNT(*) as total FROM produits'
    );

    return (int) $stmt->fetchColumn();
    }
}
