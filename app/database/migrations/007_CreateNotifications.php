<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class CreateNotifications extends Migration
{
    public function up(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER NOT NULL,
                titre TEXT NOT NULL,
                message TEXT NOT NULL,
                type TEXT NOT NULL DEFAULT 'info' CHECK (type IN ('info', 'alerte', 'succes')),
                lu INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
            )
        ");
        $this->db->exec('CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(utilisateur_id, lu)');
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS notifications');
    }
}
