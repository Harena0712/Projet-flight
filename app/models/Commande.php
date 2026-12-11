<?php

namespace app\models;

use PDO;

class Commande
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getProducts(): array
    {
        $stmt = $this->db->query(
            'SELECT id, nom, quantite, prix FROM produits
             WHERE deleted_at IS NULL
             ORDER BY nom COLLATE NOCASE ASC, id ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveProduct(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom, prix FROM produits WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function createHeader(int $fournisseurId, int $userId, ?string $comment, string $now): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO commandes (
                reference, fournisseur_id, utilisateur_id, commentaire, date_commande, created_at
             ) VALUES (
                :reference, :fournisseur_id, :utilisateur_id, :commentaire, :date_commande, :created_at
             )'
        );
        $stmt->execute([
            ':reference' => 'NOU-' . bin2hex(random_bytes(16)),
            ':fournisseur_id' => $fournisseurId,
            ':utilisateur_id' => $userId,
            ':commentaire' => $comment !== '' ? $comment : null,
            ':date_commande' => $now,
            ':created_at' => $now,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function setReference(int $id, string $reference): void
    {
        $stmt = $this->db->prepare(
            'UPDATE commandes SET reference = :reference WHERE id = :id'
        );
        $stmt->execute([
            ':reference' => $reference,
            ':id' => $id,
        ]);
    }

    public function addLine(
        int $commandeId,
        int $productId,
        string $productName,
        int $quantity,
        string $unitPrice,
        int $movementId
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO commande_lignes (
                commande_id, produit_id, produit_nom, quantite, prix_unitaire, mouvement_id
             ) VALUES (
                :commande_id, :produit_id, :produit_nom, :quantite, :prix_unitaire, :mouvement_id
             )'
        );
        $stmt->execute([
            ':commande_id' => $commandeId,
            ':produit_id' => $productId,
            ':produit_nom' => $productName,
            ':quantite' => $quantity,
            ':prix_unitaire' => $unitPrice,
            ':mouvement_id' => $movementId,
        ]);
    }

    public function getPaginated(string $search, int $page, int $perPage): array
    {
        if ($page < 1 || $perPage < 1) {
            throw new \InvalidArgumentException('La page et la limite doivent être positives.');
        }

        $where = '';
        $params = [];
        if ($search !== '') {
            $where = ' WHERE c.reference LIKE :reference OR f.nom LIKE :fournisseur';
            $term = '%' . $search . '%';
            $params = [
                ':reference' => $term,
                ':fournisseur' => $term,
            ];
        }

        $count = $this->db->prepare(
            'SELECT COUNT(*) FROM commandes AS c
             INNER JOIN fournisseurs AS f ON f.id = c.fournisseur_id' . $where
        );
        $count->execute($params);
        $totalCommandes = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($totalCommandes / $perPage));
        $page = min($page, $totalPages);

        $stmt = $this->db->prepare(
            'SELECT c.id, c.reference, c.date_commande, f.nom AS fournisseur_nom,
                    u.prenom AS utilisateur_prenom, u.nom AS utilisateur_nom,
                    COUNT(cl.id) AS lignes_count, COALESCE(SUM(cl.quantite), 0) AS quantite_totale,
                    COALESCE(SUM(cl.quantite * cl.prix_unitaire), 0) AS total
             FROM commandes AS c
             INNER JOIN fournisseurs AS f ON f.id = c.fournisseur_id
             LEFT JOIN utilisateurs AS u ON u.id = c.utilisateur_id
             LEFT JOIN commande_lignes AS cl ON cl.commande_id = c.id' . $where . '
             GROUP BY c.id
             ORDER BY c.date_commande DESC, c.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'commandes' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'totalCommandes' => $totalCommandes,
            'totalPages' => $totalPages,
            'currentPage' => $page,
        ];
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, f.nom AS fournisseur_nom, f.telephone AS fournisseur_telephone,
                    f.email AS fournisseur_email, f.adresse AS fournisseur_adresse,
                    u.prenom AS utilisateur_prenom, u.nom AS utilisateur_nom
             FROM commandes AS c
             INNER JOIN fournisseurs AS f ON f.id = c.fournisseur_id
             LEFT JOIN utilisateurs AS u ON u.id = c.utilisateur_id
             WHERE c.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$commande) {
            return null;
        }

        $lines = $this->db->prepare(
            'SELECT cl.id, cl.produit_id, cl.produit_nom,
                    COALESCE(p.nom, cl.produit_nom) AS nom_affiche,
                    cl.quantite, cl.prix_unitaire,
                    cl.quantite * cl.prix_unitaire AS total_ligne,
                    cl.mouvement_id
             FROM commande_lignes AS cl
             LEFT JOIN produits AS p ON p.id = cl.produit_id
             WHERE cl.commande_id = :commande_id
             ORDER BY cl.id ASC'
        );
        $lines->execute([':commande_id' => $id]);
        $commande['lignes'] = $lines->fetchAll(PDO::FETCH_ASSOC);
        $commande['total'] = array_sum(array_map(
            static fn(array $line): float => (float) $line['total_ligne'],
            $commande['lignes']
        ));

        return $commande;
    }
}
