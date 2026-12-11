<?php

namespace app\models;

use PDO;

class Fournisseur
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(string $search = ''): array
    {
        $sql = 'SELECT f.id, f.nom, f.telephone, f.email, f.adresse, f.created_at,
                       COUNT(c.id) AS commandes_count
                FROM fournisseurs AS f
                LEFT JOIN commandes AS c ON c.fournisseur_id = f.id';
        $params = [];

        if ($search !== '') {
            $sql .= ' WHERE f.nom LIKE :nom OR f.email LIKE :email OR f.telephone LIKE :telephone';
            $term = '%' . $search . '%';
            $params = [
                ':nom' => $term,
                ':email' => $term,
                ':telephone' => $term,
            ];
        }

        $sql .= ' GROUP BY f.id ORDER BY f.nom COLLATE NOCASE ASC, f.id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getNames(): array
    {
        $stmt = $this->db->query(
            'SELECT id, nom FROM fournisseurs ORDER BY nom COLLATE NOCASE ASC, id ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function nameExists(string $name): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM fournisseurs WHERE nom = :nom COLLATE NOCASE LIMIT 1'
        );
        $stmt->execute([':nom' => trim($name)]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            'INSERT INTO fournisseurs (nom, telephone, email, adresse, created_at, updated_at)
             VALUES (:nom, :telephone, :email, :adresse, :created_at, :updated_at)'
        );
        $stmt->execute([
            ':nom' => trim($data['nom']),
            ':telephone' => $data['telephone'] !== '' ? $data['telephone'] : null,
            ':email' => $data['email'] !== '' ? $data['email'] : null,
            ':adresse' => $data['adresse'] !== '' ? $data['adresse'] : null,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findOrCreateByName(string $name): int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM fournisseurs WHERE nom = :nom COLLATE NOCASE LIMIT 1'
        );
        $stmt->execute([':nom' => trim($name)]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        return $this->create([
            'nom' => $name,
            'telephone' => '',
            'email' => '',
            'adresse' => '',
        ]);
    }
}
