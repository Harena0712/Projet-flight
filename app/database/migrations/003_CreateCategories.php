<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class CreateCategories extends Migration
{
    public function up(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL UNIQUE,
                description TEXT NULL,
                deleted_at DATETIME NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            )
        ");
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS categories');
    }
}
