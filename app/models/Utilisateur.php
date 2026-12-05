<?php

namespace app\models;

use PDO;

class Utilisateur
{
    private PDO $db;

    private const FILLABLE = [
        'nom',
        'prenom',
        'email',
        'mot_de_passe',
        'role',
        'actif',
        'langue',
        'notifications_actives',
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
        $stmt = $this->db->prepare('SELECT * FROM utilisateurs WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM utilisateurs');

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM utilisateurs WHERE id = :id');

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
            'UPDATE utilisateurs SET ' . implode(', ', $set) . ' WHERE id = :id'
        );

        return $stmt->execute($params);
    }
}
