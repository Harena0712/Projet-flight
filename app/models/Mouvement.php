<?php

namespace app\models;

use PDO;

class Mouvement
{
    private PDO $db;

    private const FILLABLE = [
        'produit_id',
        'utilisateur_id',
        'type',
        'quantite',
        'commentaire',
        'date_mouvement',
        'created_at',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM mouvements WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM mouvements');

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM mouvements WHERE id = :id');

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
            'UPDATE mouvements SET ' . implode(', ', $set) . ' WHERE id = :id'
        );

        return $stmt->execute($params);
    }

    public function create(array $data): int
    {
        $fields = array_intersect_key($data, array_flip(self::FILLABLE));

        if (
            empty($fields['produit_id']) ||
            empty($fields['type']) ||
            empty($fields['quantite'])
        ) {
            throw new \InvalidArgumentException('Données du mouvement invalides.');
        }

        if (empty($fields['date_mouvement'])) {
            $fields['date_mouvement'] = date('Y-m-d H:i:s');
        }

        if (empty($fields['created_at'])) {
            $fields['created_at'] = date('Y-m-d H:i:s');
        }

        $columns = array_keys($fields);
        $placeholders = array_map(
            fn($column) => ':' . $column,
            $columns
        );

        $sql = 'INSERT INTO mouvements (' .
            implode(', ', $columns) .
            ') VALUES (' .
            implode(', ', $placeholders) .
            ')';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($fields);

        return (int) $this->db->lastInsertId();
    }
}
