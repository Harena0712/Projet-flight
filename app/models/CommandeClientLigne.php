<?php

namespace app\models;

use InvalidArgumentException;
use PDO;

class CommandeClientLigne
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create(
        int $commandeClientId,
        ?int $produitId,
        string $produitNom,
        int $quantite,
        float $prixUnitaire
    ): int {
        if (
            $commandeClientId < 1
            || ($produitId !== null && $produitId < 1)
            || trim($produitNom) === ''
            || $quantite < 1
            || !is_finite($prixUnitaire)
            || $prixUnitaire < 0
        ) {
            throw new InvalidArgumentException('Les données de la ligne de commande sont invalides.');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO commande_client_lignes (
                commande_client_id, produit_id, produit_nom, quantite, prix_unitaire
             ) VALUES (
                :commande_client_id, :produit_id, :produit_nom, :quantite, :prix_unitaire
             )'
        );
        $stmt->execute([
            ':commande_client_id' => $commandeClientId,
            ':produit_id' => $produitId,
            ':produit_nom' => trim($produitNom),
            ':quantite' => $quantite,
            ':prix_unitaire' => $prixUnitaire,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getByCommandeId(int $commandeClientId): array
    {
        $stmt = $this->db->prepare(
            'SELECT cl.*, COALESCE(p.nom, cl.produit_nom) AS nom_affiche,
                    cl.quantite * cl.prix_unitaire AS total_ligne
             FROM commande_client_lignes AS cl
             LEFT JOIN produits AS p ON p.id = cl.produit_id
             WHERE cl.commande_client_id = :commande_client_id
             ORDER BY cl.id ASC'
        );
        $stmt->execute([':commande_client_id' => $commandeClientId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function linkMovement(int $lineId, int $movementId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE commande_client_lignes
             SET mouvement_id = :mouvement_id
             WHERE id = :id AND mouvement_id IS NULL
               AND EXISTS (
                   SELECT 1 FROM mouvements
                   WHERE id = :movement_id_check
                     AND type = \'sortie\'
                     AND produit_id = commande_client_lignes.produit_id
                     AND quantite = commande_client_lignes.quantite
               )'
        );
        $stmt->execute([
            ':mouvement_id' => $movementId,
            ':movement_id_check' => $movementId,
            ':id' => $lineId,
        ]);

        return $stmt->rowCount() === 1;
    }
}
