<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class CreateJournalSuppressions extends Migration
{
    public function up(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS journal_suppressions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                table_nom TEXT NOT NULL CHECK (table_nom IN ('utilisateurs', 'categories', 'produits')),
                element_id INTEGER NOT NULL,
                element_libelle TEXT NULL,
                action TEXT NOT NULL CHECK (action IN ('suppression', 'restauration', 'suppression_definitive')),
                utilisateur_id INTEGER NULL,
                created_at DATETIME NOT NULL,
                FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
            )
        ");
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_journal_element ON journal_suppressions(table_nom, element_id)');
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS journal_suppressions');
    }
}
