<?php

namespace App\Database\Migrations;

use App\Database\Migration;
use RuntimeException;
use Throwable;

class AddClientOrderPreparationStatus extends Migration
{
    public function up(): void
    {
        $this->rebuild(true);
    }

    public function down(): void
    {
        $inPreparation = (int) $this->db->query(
            "SELECT COUNT(*) FROM commandes_clients WHERE statut = 'en_preparation'"
        )->fetchColumn();
        if ($inPreparation > 0) {
            throw new RuntimeException(
                'Impossible de retirer le statut en préparation tant que des commandes l’utilisent.'
            );
        }

        $this->rebuild(false);
    }

    private function rebuild(bool $withPreparationStatus): void
    {
        $this->db->exec('PRAGMA foreign_keys = OFF');

        try {
            $this->db->beginTransaction();
            $statusCheck = $withPreparationStatus
                ? "'en_attente', 'assignee', 'en_preparation', 'traitee', 'annulee'"
                : "'en_attente', 'assignee', 'traitee', 'annulee'";
            $preparationColumn = $withPreparationStatus ? 'date_preparation DATETIME NULL,' : '';
            $preparationTarget = $withPreparationStatus ? 'date_preparation,' : '';
            $preparationSource = $withPreparationStatus
                ? 'NULL,'
                : '';

            $this->db->exec(
                "CREATE TABLE commandes_clients_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    reference TEXT NOT NULL UNIQUE,
                    client_id INTEGER NULL,
                    client_nom TEXT NOT NULL,
                    client_prenom TEXT NOT NULL,
                    client_telephone TEXT NOT NULL,
                    adresse_livraison TEXT NOT NULL,
                    statut TEXT NOT NULL DEFAULT 'en_attente'
                        CHECK (statut IN ($statusCheck)),
                    assigne_par_id INTEGER NULL,
                    employe_id INTEGER NULL,
                    date_commande DATETIME NOT NULL,
                    date_assignation DATETIME NULL,
                    $preparationColumn
                    date_traitement DATETIME NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
                    FOREIGN KEY (assigne_par_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
                    FOREIGN KEY (employe_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
                )"
            );

            $targetColumns = 'id, reference, client_id, client_nom, client_prenom,
                client_telephone, adresse_livraison, statut, assigne_par_id, employe_id,
                date_commande, date_assignation, ' . $preparationTarget . '
                date_traitement, created_at, updated_at';
            $sourceColumns = 'id, reference, client_id, client_nom, client_prenom,
                client_telephone, adresse_livraison, statut, assigne_par_id, employe_id,
                date_commande, date_assignation, ' . $preparationSource . '
                date_traitement, created_at, updated_at';
            $this->db->exec(
                'INSERT INTO commandes_clients_new (' . $targetColumns . ')
                 SELECT ' . $sourceColumns . ' FROM commandes_clients'
            );

            $this->db->exec('DROP TABLE commandes_clients');
            $this->db->exec('ALTER TABLE commandes_clients_new RENAME TO commandes_clients');
            $this->db->exec(
                'CREATE INDEX IF NOT EXISTS idx_commandes_clients_statut_date
                 ON commandes_clients(statut, date_commande)'
            );
            $this->db->exec(
                'CREATE INDEX IF NOT EXISTS idx_commandes_clients_employe
                 ON commandes_clients(employe_id, statut)'
            );
            $this->db->exec(
                'CREATE INDEX IF NOT EXISTS idx_commandes_clients_client
                 ON commandes_clients(client_id, date_commande)'
            );

            if ($this->db->query('PRAGMA foreign_key_check')->fetchAll() !== []) {
                throw new RuntimeException('La migration créerait des références étrangères invalides.');
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        } finally {
            $this->db->exec('PRAGMA foreign_keys = ON');
        }
    }
}
