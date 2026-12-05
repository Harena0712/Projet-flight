<?php

namespace app\models;

use PDO;

class JournalSuppression
{
    private PDO $db;

    private const FILLABLE = [
        'table_nom',
        'element_id',
        'element_libelle',
        'action',
        'utilisateur_id',
        'created_at',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM journal_suppressions WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM journal_suppressions');

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM journal_suppressions WHERE id = :id');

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
            'UPDATE journal_suppressions SET ' . implode(', ', $set) . ' WHERE id = :id'
        );

        return $stmt->execute($params);
    }
}
