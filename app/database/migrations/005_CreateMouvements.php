<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class CreateMouvements extends Migration
{
    public function up(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS mouvements (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                produit_id INTEGER NOT NULL,
                utilisateur_id INTEGER NULL,
                type TEXT NOT NULL CHECK (type IN ('entree', 'sortie')),
                quantite INTEGER NOT NULL CHECK (quantite > 0),
                commentaire TEXT NULL,
                date_mouvement DATETIME NOT NULL,
                created_at DATETIME NULL,
                FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE RESTRICT,
                FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
            )
        ");
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_mouvements_produit ON mouvements(produit_id)');
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_mouvements_date ON mouvements(date_mouvement)');
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_mouvements_type ON mouvements(type)');
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS mouvements');
    }
}
