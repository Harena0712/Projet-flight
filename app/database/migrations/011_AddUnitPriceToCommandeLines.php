<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class AddUnitPriceToCommandeLines extends Migration
{
    public function up(): void
    {
        $this->db->exec(
            'ALTER TABLE commande_lignes
             ADD COLUMN prix_unitaire REAL NOT NULL DEFAULT 0 CHECK (prix_unitaire >= 0)'
        );
        $this->db->exec(
            'UPDATE commande_lignes
             SET prix_unitaire = COALESCE(
                 (SELECT p.prix FROM produits AS p WHERE p.id = commande_lignes.produit_id),
                 0
             )'
        );
    }

    public function down(): void
    {
        $this->db->exec('ALTER TABLE commande_lignes DROP COLUMN prix_unitaire');
    }
}
