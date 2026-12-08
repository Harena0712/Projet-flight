<?php

namespace App\Database\Migrations;

use App\Database\Migration;

class CreateJournalActivites extends Migration
{
    public function up(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS journal_activites (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                action TEXT NOT NULL,
                entity_type TEXT NOT NULL,
                entity_id INTEGER NULL,
                description TEXT NOT NULL,
                utilisateur_id INTEGER NULL,
                utilisateur_nom TEXT NOT NULL,
                utilisateur_email TEXT NOT NULL,
                utilisateur_role TEXT NOT NULL,
                created_at DATETIME NOT NULL
            )
        ");
        $this->db->exec(
            'CREATE INDEX IF NOT EXISTS idx_journal_activites_date
             ON journal_activites(created_at, id)'
        );
        $this->db->exec(
            'CREATE INDEX IF NOT EXISTS idx_journal_activites_utilisateur
             ON journal_activites(utilisateur_id, created_at)'
        );

        $this->db->exec("
            INSERT INTO journal_activites (
                action, entity_type, entity_id, description,
                utilisateur_id, utilisateur_nom, utilisateur_email, utilisateur_role, created_at
            )
            SELECT
                CASE m.type
                    WHEN 'entree' THEN 'mouvement_entree'
                    ELSE 'mouvement_sortie'
                END,
                'mouvement',
                m.id,
                'Mouvement ' || m.type || ' de ' || m.quantite || ' unité(s) pour le produit « '
                    || COALESCE(p.nom, 'supprimé') || ' »',
                m.utilisateur_id,
                COALESCE(NULLIF(TRIM(u.prenom || ' ' || u.nom), ''), 'Utilisateur inconnu'),
                COALESCE(u.email, ''),
                COALESCE(u.role, 'inconnu'),
                COALESCE(m.created_at, m.date_mouvement)
            FROM mouvements AS m
            LEFT JOIN produits AS p ON p.id = m.produit_id
            LEFT JOIN utilisateurs AS u ON u.id = m.utilisateur_id
        ");

        $this->db->exec("
            INSERT INTO journal_activites (
                action, entity_type, entity_id, description,
                utilisateur_id, utilisateur_nom, utilisateur_email, utilisateur_role, created_at
            )
            SELECT
                js.action,
                js.table_nom,
                js.element_id,
                UPPER(SUBSTR(js.action, 1, 1)) || SUBSTR(js.action, 2) || ' : « '
                    || COALESCE(js.element_libelle, 'élément inconnu') || ' »',
                js.utilisateur_id,
                COALESCE(NULLIF(TRIM(u.prenom || ' ' || u.nom), ''), 'Utilisateur inconnu'),
                COALESCE(u.email, ''),
                COALESCE(u.role, 'inconnu'),
                js.created_at
            FROM journal_suppressions AS js
            LEFT JOIN utilisateurs AS u ON u.id = js.utilisateur_id
        ");
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS journal_activites');
    }
}
