<?php

namespace app\models;

use PDO;

class Categorie
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM categories WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT * FROM categories
             WHERE deleted_at IS NULL
             ORDER BY nom COLLATE NOCASE ASC, id ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPaginated(string $search, int $page, int $perPage): array
    {
        if ($page < 1 || $perPage < 1) {
            throw new \InvalidArgumentException('La page et la limite doivent être positives.');
        }

        $conditions = ['c.deleted_at IS NULL'];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(c.nom LIKE :search_nom OR c.description LIKE :search_description)';
            $params[':search_nom'] = '%' . $search . '%';
            $params[':search_description'] = '%' . $search . '%';
        }
        $where = implode(' AND ', $conditions);

        $count = $this->db->prepare('SELECT COUNT(*) FROM categories AS c WHERE ' . $where);
        foreach ($params as $name => $value) {
            $count->bindValue($name, $value, PDO::PARAM_STR);
        }
        $count->execute();
        $totalCategories = (int) $count->fetchColumn();

        $totalPages = max(1, (int) ceil($totalCategories / $perPage));
        $page = min($page, $totalPages);

        $query = $this->db->prepare(
            'SELECT c.id, c.nom, c.description, c.created_at, COUNT(p.id) AS produits_count
             FROM categories AS c
             LEFT JOIN produits AS p
               ON p.categorie_id = c.id AND p.deleted_at IS NULL
             WHERE ' . $where . '
             GROUP BY c.id
             ORDER BY c.nom COLLATE NOCASE ASC, c.id ASC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $query->bindValue($name, $value, PDO::PARAM_STR);
        }
        $query->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $query->execute();

        return [
            'categories' => $query->fetchAll(PDO::FETCH_ASSOC),
            'totalCategories' => $totalCategories,
            'totalPages' => $totalPages,
            'currentPage' => $page,
        ];
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM categories WHERE nom = :nom';
        $params = [':nom' => $name];

        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $params[':id'] = $exceptId;
        }

        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $name = $data['nom'] ?? null;
        $description = $data['description'] ?? null;
        if (!is_string($name) || !is_string($description) || trim($name) === '') {
            throw new \InvalidArgumentException('Les données de la catégorie sont invalides.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            'INSERT INTO categories (nom, description, created_at, updated_at)
             VALUES (:nom, :description, :created_at, :updated_at)'
        );
        $stmt->execute([
            ':nom' => trim($name),
            ':description' => $description !== '' ? $description : null,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = :id');

        return $stmt->execute([':id' => $id]);
    }

    public function update(int $id, array $data): bool
    {
        $name = $data['nom'] ?? null;
        $description = $data['description'] ?? null;
        if (
            !is_string($name)
            || !is_string($description)
            || trim($name) === ''
        ) {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE categories
             SET nom = :nom, description = :description, updated_at = :updated_at
             WHERE id = :id AND deleted_at IS NULL'
        );

        $stmt->execute([
            ':nom' => trim($name),
            ':description' => $description !== '' ? $description : null,
            ':updated_at' => gmdate('Y-m-d H:i:s'),
            ':id' => $id,
        ]);

        return $stmt->rowCount() === 1;
    }
}
