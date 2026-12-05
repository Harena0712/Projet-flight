<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class CreateProduits extends Migration
{
    public function up(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS produits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                description TEXT NULL,
                categorie_id INTEGER NOT NULL,
                prix REAL NOT NULL DEFAULT 0 CHECK (prix >= 0),
                quantite INTEGER NOT NULL DEFAULT 0 CHECK (quantite >= 0),
                seuil_minimum INTEGER NOT NULL DEFAULT 0 CHECK (seuil_minimum >= 0),
                deleted_at DATETIME NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT
            )
        ");
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_produits_nom ON produits(nom)');
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_produits_categorie ON produits(categorie_id)');
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS produits');
    }
}
