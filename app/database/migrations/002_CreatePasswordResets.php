<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class CreatePasswordResets extends Migration
{
    public function up(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL,
                token_hash TEXT NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                created_at DATETIME NULL
            )
        ");
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_password_resets_email ON password_resets(email)');
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS password_resets');
    }
}
