<?php

namespace App\Database\Migrations;

use App\Database\Migration;
use RuntimeException;
use Throwable;

class AddClientOrdersAndEmailVerification extends Migration
{
    public function up(): void
    {
        $this->db->exec('PRAGMA foreign_keys = OFF');

        try {
            $this->db->beginTransaction();

            if (!$this->hasColumn('utilisateurs', 'email_verified_at')) {
                $this->rebuildUsersTable(true, true);
            }

            $this->db->exec(
                'CREATE TABLE IF NOT EXISTS email_verification_tokens (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    utilisateur_id INTEGER NOT NULL,
                    email_cible TEXT NOT NULL,
                    motif TEXT NOT NULL CHECK (motif IN (\'inscription\', \'changement_email\')),
                    token_hash TEXT NOT NULL UNIQUE,
                    expires_at DATETIME NOT NULL,
                    used_at DATETIME NULL,
                    invalidated_at DATETIME NULL,
                    created_at DATETIME NOT NULL,
                    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
                )'
            );
            $this->db->exec(
                'CREATE TABLE IF NOT EXISTS commandes_clients (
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
                'CREATE TABLE IF NOT EXISTS commande_client_lignes (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    commande_client_id INTEGER NOT NULL,
                    produit_id INTEGER NULL,
                    produit_nom TEXT NOT NULL,
                    quantite INTEGER NOT NULL CHECK (quantite > 0),
                    prix_unitaire REAL NOT NULL DEFAULT 0 CHECK (prix_unitaire >= 0),
                    mouvement_id INTEGER NULL UNIQUE,
                    FOREIGN KEY (commande_client_id) REFERENCES commandes_clients(id) ON DELETE RESTRICT,
                    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL,
                    FOREIGN KEY (mouvement_id) REFERENCES mouvements(id) ON DELETE SET NULL
                )'
            );
            $this->db->exec(
                'CREATE INDEX IF NOT EXISTS idx_email_verification_user
                 ON email_verification_tokens(utilisateur_id, motif, expires_at)'
            );
            $this->db->exec(
                'CREATE INDEX IF NOT EXISTS idx_commandes_clients_statut_date
                 ON commandes_clients(statut, date_commande)'
            );
            $this->db->exec(
                'CREATE INDEX IF NOT EXISTS idx_commandes_clients_employe
                 ON commandes_clients(employe_id, statut)'
            );
            $this->db->exec(
                'CREATE INDEX IF NOT EXISTS idx_commande_client_lignes_commande
                 ON commande_client_lignes(commande_client_id)'
            );

            $violations = $this->db->query('PRAGMA foreign_key_check')->fetchAll();
            if ($violations !== []) {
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

    public function down(): void
    {
        $managers = (int) $this->db->query(
            "SELECT COUNT(*) FROM utilisateurs WHERE role = 'gestionnaire'"
        )->fetchColumn();
        if ($managers > 0) {
            throw new RuntimeException(
                'Impossible de revenir en arrière tant que des comptes gestionnaire existent.'
            );
        }

        $this->db->exec('PRAGMA foreign_keys = OFF');

        try {
            $this->db->beginTransaction();
            $this->db->exec('DROP TABLE IF EXISTS commande_client_lignes');
            $this->db->exec('DROP TABLE IF EXISTS commandes_clients');
            $this->db->exec('DROP TABLE IF EXISTS email_verification_tokens');

            if ($this->hasColumn('utilisateurs', 'email_verified_at')) {
                $this->rebuildUsersTable(false, false);
            }

            $violations = $this->db->query('PRAGMA foreign_key_check')->fetchAll();
            if ($violations !== []) {
                throw new RuntimeException('Le retour arrière créerait des références étrangères invalides.');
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

    private function hasColumn(string $table, string $column): bool
    {
        foreach ($this->db->query('PRAGMA table_info("' . $table . '")')->fetchAll() as $field) {
            if ($field['name'] === $column) {
                return true;
            }
        }

        return false;
    }

    private function rebuildUsersTable(bool $withEmailVerification, bool $allowManager): void
    {
        $emailColumns = $withEmailVerification
            ? 'email_verified_at DATETIME NULL, email_en_attente TEXT NULL UNIQUE,'
            : '';
        $roleValues = $allowManager
            ? "'admin', 'gestionnaire', 'employe'"
            : "'admin', 'employe'";
        $targetColumns = $withEmailVerification
            ? 'id, nom, prenom, email, email_verified_at, email_en_attente, mot_de_passe'
            : 'id, nom, prenom, email, mot_de_passe';
        $sourceColumns = $withEmailVerification
            ? 'id, nom, prenom, email, NULL, NULL, mot_de_passe'
            : 'id, nom, prenom, email, mot_de_passe';

        $this->db->exec(
            "CREATE TABLE utilisateurs_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                $emailColumns
                mot_de_passe TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'employe'
                    CHECK (role IN ($roleValues)),
                actif INTEGER NOT NULL DEFAULT 1,
                langue TEXT NOT NULL DEFAULT 'fr',
                notifications_actives INTEGER NOT NULL DEFAULT 1,
                deleted_at DATETIME NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                session_version INTEGER NOT NULL DEFAULT 0
            )"
        );
        $this->db->exec(
            "INSERT INTO utilisateurs_new (
                $targetColumns, role, actif, langue, notifications_actives,
                deleted_at, created_at, updated_at, session_version
             )
             SELECT
                $sourceColumns, role, actif, langue, notifications_actives,
                deleted_at, created_at, updated_at, session_version
             FROM utilisateurs"
        );
        $this->db->exec('DROP TABLE utilisateurs');
        $this->db->exec('ALTER TABLE utilisateurs_new RENAME TO utilisateurs');
    }
}
