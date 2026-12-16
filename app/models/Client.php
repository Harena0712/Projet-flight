<?php

namespace app\models;

use InvalidArgumentException;
use PDO;

class Client
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findOrCreate(string $nom, string $prenom, string $telephone, string $adresse, string $now): int
    {
        foreach ([$nom, $prenom, $telephone, $adresse] as $value) {
            if (trim($value) === '') {
                throw new InvalidArgumentException('Les coordonnées du client sont obligatoires.');
            }
        }

        $telephone = trim($telephone);
        $existing = $this->db->prepare(
            'SELECT id FROM clients WHERE telephone = :telephone AND deleted_at IS NULL LIMIT 1'
        );
        $existing->execute([':telephone' => $telephone]);
        $id = $existing->fetchColumn();

        if ($id !== false) {
            $update = $this->db->prepare(
                'UPDATE clients
                 SET nom = :nom, prenom = :prenom, adresse = :adresse, updated_at = :updated_at
                 WHERE id = :id AND deleted_at IS NULL'
            );
            $update->execute([
                ':nom' => trim($nom),
                ':prenom' => trim($prenom),
                ':adresse' => trim($adresse),
                ':updated_at' => $now,
                ':id' => (int) $id,
            ]);

            return (int) $id;
        }

        $insert = $this->db->prepare(
            'INSERT INTO clients (nom, prenom, telephone, adresse, created_at, updated_at)
             VALUES (:nom, :prenom, :telephone, :adresse, :created_at, :updated_at)'
        );
        $insert->execute([
            ':nom' => trim($nom),
            ':prenom' => trim($prenom),
            ':telephone' => $telephone,
            ':adresse' => trim($adresse),
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getPaginated(string $search, int $page, int $perPage): array
    {
        if ($page < 1 || $perPage < 1) {
            throw new InvalidArgumentException('La page et la limite doivent être positives.');
        }

        $where = 'c.deleted_at IS NULL';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (c.nom LIKE :nom OR c.prenom LIKE :prenom OR c.telephone LIKE :telephone)';
            $term = '%' . $search . '%';
            $params = [':nom' => $term, ':prenom' => $term, ':telephone' => $term];
        }
        $count = $this->db->prepare('SELECT COUNT(*) FROM clients AS c WHERE ' . $where);
        $count->execute($params);
        $totalClients = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($totalClients / $perPage));
        $page = min($page, $totalPages);

        $query = $this->db->prepare(
            'SELECT c.id, c.nom, c.prenom, c.telephone, c.adresse, c.created_at,
                    COUNT(cc.id) AS commandes_count
             FROM clients AS c
             LEFT JOIN commandes_clients AS cc ON cc.client_id = c.id
             WHERE ' . $where . '
             GROUP BY c.id
             ORDER BY c.created_at DESC, c.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $query->bindValue($key, $value, PDO::PARAM_STR);
        }
        $query->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $query->execute();

        return [
            'clients' => $query->fetchAll(PDO::FETCH_ASSOC),
            'totalClients' => $totalClients,
            'totalPages' => $totalPages,
            'currentPage' => $page,
        ];
    }

    public function getById(int $id): ?array
    {
        $query = $this->db->prepare(
            'SELECT * FROM clients WHERE id = :id AND deleted_at IS NULL LIMIT 1'
        );
        $query->execute([':id' => $id]);
        $client = $query->fetch(PDO::FETCH_ASSOC);
        if (!$client) {
            return null;
        }

        $orders = $this->db->prepare(
            'SELECT id, reference, statut, date_commande
             FROM commandes_clients
             WHERE client_id = :client_id
             ORDER BY date_commande DESC, id DESC'
        );
        $orders->execute([':client_id' => $id]);
        $client['commandes'] = $orders->fetchAll(PDO::FETCH_ASSOC);

        return $client;
    }

    public function softDelete(int $id, string $deletedAt): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE clients SET deleted_at = :deleted_at, updated_at = :updated_at
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':deleted_at' => $deletedAt, ':updated_at' => $deletedAt, ':id' => $id]);

        return $stmt->rowCount() === 1;
    }
}
