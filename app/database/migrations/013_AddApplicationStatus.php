<?php

namespace App\Database\Migrations;

use App\Database\Migration;
use PDO;

class AddApplicationStatus extends Migration
{
    public function up(): void
    {
        $columns = $this->db->query('PRAGMA table_info(utilisateurs)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('statut_candidature', $columns, true)) {
            $this->db->exec(
                "ALTER TABLE utilisateurs
                 ADD COLUMN statut_candidature TEXT NOT NULL DEFAULT 'acceptee'
                 CHECK (statut_candidature IN ('en_attente', 'acceptee', 'refusee'))"
            );
        }

        $this->db->exec(
            "UPDATE utilisateurs
             SET email_verified_at = COALESCE(created_at, CURRENT_TIMESTAMP)
             WHERE email_verified_at IS NULL"
        );
        $this->db->exec(
            'CREATE INDEX IF NOT EXISTS idx_utilisateurs_candidature
             ON utilisateurs(statut_candidature, created_at)'
        );
    }

    public function down(): void
    {
        $this->db->exec('DROP INDEX IF EXISTS idx_utilisateurs_candidature');
        $this->db->exec('ALTER TABLE utilisateurs DROP COLUMN statut_candidature');
    }
}
