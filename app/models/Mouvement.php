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

    public function getProductHistory(
        int $productId,
        string $type,
        ?string $dateFrom,
        ?string $dateTo,
        string $sort,
        string $direction,
        int $page,
        int $limit
    ): array {
        if ($productId < 1 || $page < 1 || $limit < 1) {
            throw new \InvalidArgumentException('Paramètres de pagination invalides.');
        }

        if (!in_array($type, ['', 'entree', 'sortie'], true)) {
            throw new \InvalidArgumentException('Type de mouvement invalide.');
        }

        $sortColumns = [
            'date' => 'm.date_mouvement',
            'type' => 'm.type',
            'quantite' => 'm.quantite',
        ];
        if (!isset($sortColumns[$sort]) || !in_array($direction, ['asc', 'desc'], true)) {
            throw new \InvalidArgumentException('Critère de tri invalide.');
        }

        $conditions = ['m.produit_id = :produit_id'];
        $params = [':produit_id' => $productId];
        if ($type !== '') {
            $conditions[] = 'm.type = :type';
            $params[':type'] = $type;
        }
        if ($dateFrom !== null) {
            $conditions[] = 'm.date_mouvement >= :date_from';
            $params[':date_from'] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== null) {
            $conditions[] = 'm.date_mouvement <= :date_to';
            $params[':date_to'] = $dateTo . ' 23:59:59';
        }

        $where = implode(' AND ', $conditions);
        $count = $this->db->prepare(
            'SELECT COUNT(*) FROM mouvements AS m WHERE ' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $limit));
        $page = min(max(1, $page), $totalPages);
        $offset = ($page - 1) * $limit;
        $sortColumn = $sortColumns[$sort];
        $sortDirection = strtoupper($direction);
        $orderBy = $sort === 'date'
            ? "m.date_mouvement $sortDirection, m.id $sortDirection"
            : "$sortColumn $sortDirection, m.date_mouvement DESC, m.id DESC";

        $stmt = $this->db->prepare(
            'SELECT m.id, m.produit_id, m.type, m.quantite, m.commentaire, m.date_mouvement,
                    (
                        p.quantite - COALESCE(
                            (
                                SELECT SUM(
                                    CASE
                                        WHEN future.type = \'entree\' THEN future.quantite
                                        ELSE -future.quantite
                                    END
                                )
                                FROM mouvements AS future
                                WHERE future.produit_id = m.produit_id
                                  AND (
                                      future.date_mouvement > m.date_mouvement
                                      OR (
                                          future.date_mouvement = m.date_mouvement
                                          AND future.id > m.id
                                      )
                                  )
                            ),
                            0
                        )
                    ) AS reste
             FROM mouvements AS m
             INNER JOIN produits AS p ON p.id = m.produit_id
             WHERE ' . $where . "
             ORDER BY $orderBy
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, $key === ':produit_id' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'mouvements' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => $totalPages,
            ],
        ];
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
