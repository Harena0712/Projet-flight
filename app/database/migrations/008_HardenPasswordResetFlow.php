<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class HardenPasswordResetFlow extends Migration
{
    public function up(): void
    {
        $this->db->exec(
            'ALTER TABLE utilisateurs
             ADD COLUMN session_version INTEGER NOT NULL DEFAULT 0'
        );
        $this->db->exec(
            'ALTER TABLE password_resets
             ADD COLUMN user_id INTEGER NULL REFERENCES utilisateurs(id) ON DELETE CASCADE'
        );
        $this->db->exec(
            'CREATE INDEX IF NOT EXISTS idx_password_resets_user_id
             ON password_resets(user_id)'
        );
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS password_reset_attempts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                requester_hash TEXT NOT NULL,
                created_at DATETIME NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE INDEX IF NOT EXISTS idx_password_reset_attempts_requester_created
             ON password_reset_attempts(requester_hash, created_at)'
        );
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS password_reset_attempts');
        $this->db->exec('DROP INDEX IF EXISTS idx_password_resets_user_id');
        $this->db->exec('ALTER TABLE password_resets DROP COLUMN user_id');
        $this->db->exec('ALTER TABLE utilisateurs DROP COLUMN session_version');
    }
}
