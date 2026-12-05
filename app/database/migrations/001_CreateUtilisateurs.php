<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class CreateUtilisateurs extends Migration
{
    public function up(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS utilisateurs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'employe' CHECK (role IN ('admin', 'employe')),
                actif INTEGER NOT NULL DEFAULT 1,
                langue TEXT NOT NULL DEFAULT 'fr',
                notifications_actives INTEGER NOT NULL DEFAULT 1,
                deleted_at DATETIME NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            )
        ");
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS utilisateurs');
    }
}
