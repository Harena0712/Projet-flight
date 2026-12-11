<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class CreateFournisseursCommandes extends Migration
{
    public function up(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS fournisseurs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL COLLATE NOCASE UNIQUE,
                telephone TEXT NULL,
                email TEXT NULL,
                adresse TEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            )
        ");

        $this->db->exec("
            CREATE TABLE IF NOT EXISTS commandes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reference TEXT NULL UNIQUE,
                fournisseur_id INTEGER NOT NULL,
                utilisateur_id INTEGER NULL,
                commentaire TEXT NULL,
                date_commande DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                FOREIGN KEY (fournisseur_id) REFERENCES fournisseurs(id) ON DELETE RESTRICT,
                FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
            )
        ");

        $this->db->exec("
            CREATE TABLE IF NOT EXISTS commande_lignes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                commande_id INTEGER NOT NULL,
                produit_id INTEGER NULL,
                produit_nom TEXT NOT NULL,
                quantite INTEGER NOT NULL CHECK (quantite > 0),
                mouvement_id INTEGER NULL UNIQUE,
                FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE RESTRICT,
                FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL,
                FOREIGN KEY (mouvement_id) REFERENCES mouvements(id) ON DELETE SET NULL
            )
        ");

        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_fournisseurs_nom ON fournisseurs(nom)');
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_commandes_date ON commandes(date_commande, id)');
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_commandes_fournisseur ON commandes(fournisseur_id, date_commande)');
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_commande_lignes_commande ON commande_lignes(commande_id)');
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS commande_lignes');
        $this->db->exec('DROP TABLE IF EXISTS commandes');
        $this->db->exec('DROP TABLE IF EXISTS fournisseurs');
    }
}
