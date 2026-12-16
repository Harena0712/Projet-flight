<?php

namespace App\Database\Migrations;

use App\Database\Migration;
use PDO;

class CreateClientRecords extends Migration
{
    public function up(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS clients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                telephone TEXT NOT NULL,
                adresse TEXT NOT NULL,
                deleted_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_clients_telephone_active
             ON clients(telephone) WHERE deleted_at IS NULL'
        );

        $columns = $this->db->query('PRAGMA table_info(commandes_clients)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('client_id', $columns, true)) {
            $this->db->exec(
                'ALTER TABLE commandes_clients
                 ADD COLUMN client_id INTEGER NULL REFERENCES clients(id) ON DELETE SET NULL'
            );
        }
        $this->db->exec(
            'CREATE INDEX IF NOT EXISTS idx_commandes_clients_client
             ON commandes_clients(client_id, date_commande)'
        );
    }

    public function down(): void
    {
        $this->db->exec('PRAGMA foreign_keys = OFF');
        try {
            $this->db->beginTransaction();
            $this->db->exec('DROP INDEX IF EXISTS idx_commandes_clients_client');
            $this->db->exec(
                'CREATE TABLE commandes_clients_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    reference TEXT NOT NULL UNIQUE,
                    client_nom TEXT NOT NULL,
                    client_prenom TEXT NOT NULL,
                    client_telephone TEXT NOT NULL,
                    adresse_livraison TEXT NOT NULL,
                    statut TEXT NOT NULL DEFAULT \'en_attente\'
                        CHECK (statut IN (\'en_attente\', \'assignee\', \'traitee\', \'annulee\')),
                    assigne_par_id INTEGER NULL,
                    employe_id INTEGER NULL,
                    date_commande DATETIME NOT NULL,
                    date_assignation DATETIME NULL,
                    date_traitement DATETIME NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    FOREIGN KEY (assigne_par_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
                    FOREIGN KEY (employe_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
                )'
            );
            $this->db->exec(
                'INSERT INTO commandes_clients_new (
                    id, reference, client_nom, client_prenom, client_telephone,
                    adresse_livraison, statut, assigne_par_id, employe_id,
                    date_commande, date_assignation, date_traitement, created_at, updated_at
                 )
                 SELECT id, reference, client_nom, client_prenom, client_telephone,
                        adresse_livraison, statut, assigne_par_id, employe_id,
                        date_commande, date_assignation, date_traitement, created_at, updated_at
                 FROM commandes_clients'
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
            $this->db->exec('DROP INDEX IF EXISTS idx_clients_telephone_active');
            $this->db->exec('DROP TABLE IF EXISTS clients');
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        } finally {
            $this->db->exec('PRAGMA foreign_keys = ON');
        }

        if ($this->db->query('PRAGMA foreign_key_check')->fetchAll() !== []) {
            throw new \RuntimeException('Le retour arrière créerait des références étrangères invalides.');
        }
    }
}
