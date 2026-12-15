<?php

namespace App\Database\Migrations;

use App\Database\Migration;
use RuntimeException;

class AutoActivateEmployeeApplicants extends Migration
{
    public function up(): void
    {
        $this->db->exec(
            "UPDATE utilisateurs
             SET role = 'employe',
                 statut_candidature = 'acceptee',
                 actif = CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE actif END,
                 updated_at = CURRENT_TIMESTAMP
             WHERE statut_candidature = 'en_attente' AND deleted_at IS NULL"
        );
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Cette migration ne peut pas être annulée sans désactiver des comptes employés déjà vérifiés.'
        );
    }
}
