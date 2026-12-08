<?php

namespace App\Database\Seeds;

use App\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026); // données reproductibles
        $now = date('Y-m-d H:i:s');

        $this->db->beginTransaction();
        try {
            $this->seedUtilisateurs($now);
            $this->seedCategories($now);
            $this->seedProduitsEtMouvements($now);
            $this->seedCorbeille($now);
            $this->seedNotifications($now);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function seedUtilisateurs(string $now): void
    {
        $hash = fn(string $p) => password_hash($p, PASSWORD_DEFAULT);

        $this->insertBatch('utilisateurs', [
            ['nom' => 'Rakoto',     'prenom' => 'Rojo',    'email' => 'admin@easystock.mg',   'mot_de_passe' => $hash('admin123'),   'role' => 'admin',   'actif' => 1, 'langue' => 'fr', 'notifications_actives' => 1, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['nom' => 'Rasoa',      'prenom' => 'Sitraka', 'email' => 'sitraka@easystock.mg', 'mot_de_passe' => $hash('employe123'), 'role' => 'employe', 'actif' => 1, 'langue' => 'fr', 'notifications_actives' => 1, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['nom' => 'Andria',     'prenom' => 'Tiana',   'email' => 'tiana@easystock.mg',   'mot_de_passe' => $hash('employe123'), 'role' => 'employe', 'actif' => 1, 'langue' => 'fr', 'notifications_actives' => 0, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['nom' => 'Randria',    'prenom' => 'Miora',   'email' => 'miora@easystock.mg',   'mot_de_passe' => $hash('employe123'), 'role' => 'employe', 'actif' => 0, 'langue' => 'fr', 'notifications_actives' => 1, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function seedCategories(string $now): void
    {
        $this->insertBatch('categories', [
            ['nom' => 'Informatique',         'description' => 'Ordinateurs, périphériques et accessoires.',    'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['nom' => 'Fournitures de bureau', 'description' => 'Papeterie, stylos, classeurs, agrafeuses.',    'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['nom' => 'Mobilier',             'description' => 'Chaises, bureaux et rangements.',               'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['nom' => 'Entretien',            'description' => 'Produits de nettoyage et d\'hygiène.',          'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['nom' => 'Alimentation',         'description' => 'Boissons et produits pour la salle de pause.',  'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Chaque produit : [nom, description, categorie_id, prix, stock final voulu, seuil minimum].
     * Les stocks finaux sont obtenus par de vrais mouvements : le stock affiché
     * est donc cohérent avec l'historique.
     */
    private function seedProduitsEtMouvements(string $now): void
    {
        $produits = [
            ['Ordinateur portable 15"',  'PC portable 8 Go RAM, 256 Go SSD.',     1, 1850000, 12, 5],
            ['Souris sans fil',          'Souris optique USB 2,4 GHz.',            1,   25000, 45, 15],
            ['Clavier AZERTY',           'Clavier USB filaire.',                   1,   35000,  8, 10],
            ['Écran 24 pouces',          'Écran Full HD HDMI.',                    1,  480000,  0, 4],
            ['Clé USB 32 Go',            'Clé USB 3.0.',                           1,   18000, 60, 20],
            ['Ramette papier A4',        'Papier 80 g, 500 feuilles.',             2,   14000, 120, 40],
            ['Stylos bille bleus (x50)', 'Boîte de 50 stylos.',                    2,   22000, 25, 10],
            ['Classeur à levier',        'Classeur format A4 dos 80 mm.',          2,    6500,  6, 15],
            ['Agrafeuse',                'Agrafeuse de bureau métal.',             2,   12000, 18, 5],
            ['Chaise de bureau',         'Chaise ergonomique avec accoudoirs.',    3,  210000,  9, 4],
            ['Bureau 120 cm',            'Bureau en bois, 2 tiroirs.',             3,  350000,  3, 3],
            ['Armoire métallique',       'Armoire 2 portes avec clé.',             3,  520000,  0, 2],
            ['Savon liquide 5 L',        'Bidon de 5 litres.',                     4,   28000, 14, 6],
            ['Désinfectant surfaces',    'Flacon 1 L.',                            4,   11000, 30, 12],
            ['Café moulu 1 kg',          'Café torréfié, paquet 1 kg.',            5,   32000,  5, 8],
            ['Eau minérale 1,5 L (x6)',  'Pack de 6 bouteilles.',                  5,   12000, 70, 25],
        ];

        $insProd = $this->db->prepare(
            'INSERT INTO produits (nom, description, categorie_id, prix, quantite, seuil_minimum, created_at, updated_at)
             VALUES (?, ?, ?, ?, 0, ?, ?, ?)'
        );
        $insMvt = $this->db->prepare(
            'INSERT INTO mouvements (produit_id, utilisateur_id, type, quantite, commentaire, date_mouvement, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insActivity = $this->db->prepare(
            'INSERT INTO journal_activites (
                action, entity_type, entity_id, description,
                utilisateur_id, utilisateur_nom, utilisateur_email, utilisateur_role, created_at
            ) VALUES (
                :action, :entity_type, :entity_id, :description,
                :utilisateur_id, :utilisateur_nom, :utilisateur_email, :utilisateur_role, :created_at
            )'
        );
        $majStock = $this->db->prepare('UPDATE produits SET quantite = quantite + ?, updated_at = ? WHERE id = ?');

        $users   = [1, 2, 3]; // admin + employés actifs
        $actors = [];
        foreach ($this->db->query('SELECT id, prenom, nom, email, role FROM utilisateurs')->fetchAll(\PDO::FETCH_ASSOC) as $actor) {
            $actors[(int) $actor['id']] = $actor;
        }
        $depart  = strtotime('-60 days');
        $fmt     = fn(int $ts) => date('Y-m-d H:i:s', $ts);
        $comEnt  = ['Réapprovisionnement fournisseur', 'Livraison', 'Retour de service', 'Stock initial'];
        $comSort = ['Demande service comptabilité', 'Demande service RH', 'Distribution équipe', 'Usage interne', 'Remplacement'];

        foreach ($produits as [$nom, $desc, $cat, $prix, $final, $seuil]) {
            $insProd->execute([$nom, $desc, $cat, $prix, $seuil, $fmt($depart), $fmt($depart)]);
            $pid = (int) $this->db->lastInsertId();

            $events = []; // [timestamp, type, quantité, commentaire]

            // Sorties étalées sur 60 jours
            $nbSorties = mt_rand(4, 9);
            $sommeS = 0;
            for ($i = 0; $i < $nbSorties; $i++) {
                $q = mt_rand(1, max(1, (int) ceil(max($final, 10) / 6)));
                $sommeS += $q;
                $events[] = [strtotime('-' . mt_rand(0, 58) . ' days -' . mt_rand(0, 600) . ' minutes'), 'sortie', $q, $comSort[array_rand($comSort)]];
            }

            // Entrées complémentaires uniquement pour les produits bien approvisionnés
            $sommeE = 0;
            if ($final >= 20) {
                $nbEnt = mt_rand(1, 2);
                for ($i = 0; $i < $nbEnt; $i++) {
                    $q = mt_rand(3, 10);
                    $sommeE += $q;
                    $events[] = [strtotime('-' . mt_rand(5, 50) . ' days -' . mt_rand(0, 600) . ' minutes'), 'entree', $q, $comEnt[array_rand($comEnt)]];
                }
            }

            // Entrée initiale calculée pour retomber exactement sur le stock voulu
            $initiale = $final + $sommeS - $sommeE;
            array_unshift($events, [$depart + 3600, 'entree', $initiale, 'Stock initial']);

            usort($events, fn($a, $b) => $a[0] <=> $b[0]);

            foreach ($events as [$ts, $type, $q, $com]) {
                $uid = $users[array_rand($users)];
                $insMvt->execute([$pid, $uid, $type, $q, $com, $fmt($ts), $fmt($ts)]);
                $movementId = (int) $this->db->lastInsertId();
                $actor = $actors[$uid];
                $insActivity->execute([
                    ':action' => $type === 'entree' ? 'mouvement_entree' : 'mouvement_sortie',
                    ':entity_type' => 'mouvement',
                    ':entity_id' => $movementId,
                    ':description' => ($type === 'entree' ? 'Entrée' : 'Sortie') . ' de ' . $q . ' unité(s) pour le produit « ' . $nom . ' » — ' . $com,
                    ':utilisateur_id' => $uid,
                    ':utilisateur_nom' => $actor['prenom'] . ' ' . $actor['nom'],
                    ':utilisateur_email' => $actor['email'],
                    ':utilisateur_role' => $actor['role'],
                    ':created_at' => $fmt($ts),
                ]);
                $majStock->execute([$type === 'entree' ? $q : -$q, $fmt($ts), $pid]);
            }
        }
    }

    // Éléments dans la corbeille + journal, pour tester les écrans de suppression
    private function seedCorbeille(string $now): void
    {
        $this->db->prepare(
            "INSERT INTO categories (nom, description, deleted_at, created_at, updated_at)
             VALUES ('Anciennes fournitures', 'Catégorie abandonnée.', ?, ?, ?)"
        )->execute([$now, $now, $now]);
        $catId = (int) $this->db->lastInsertId();

        $this->db->prepare(
            "INSERT INTO produits (nom, description, categorie_id, prix, quantite, seuil_minimum, deleted_at, created_at, updated_at)
             VALUES ('Télécopieur (fax)', 'Matériel obsolète.', 1, 90000, 0, 0, ?, ?, ?)"
        )->execute([$now, $now, $now]);
        $prodId = (int) $this->db->lastInsertId();

        $this->insertBatch('journal_suppressions', [
            ['table_nom' => 'categories', 'element_id' => $catId,  'element_libelle' => 'Anciennes fournitures', 'action' => 'suppression', 'utilisateur_id' => 1, 'created_at' => $now],
            ['table_nom' => 'produits',   'element_id' => $prodId, 'element_libelle' => 'Télécopieur (fax)',     'action' => 'suppression', 'utilisateur_id' => 1, 'created_at' => $now],
        ]);
        $this->insertBatch('journal_activites', [
            [
                'action' => 'suppression',
                'entity_type' => 'categories',
                'entity_id' => $catId,
                'description' => 'Catégorie « Anciennes fournitures » supprimée.',
                'utilisateur_id' => 1,
                'utilisateur_nom' => 'Rojo Rakoto',
                'utilisateur_email' => 'admin@easystock.mg',
                'utilisateur_role' => 'admin',
                'created_at' => $now,
            ],
            [
                'action' => 'suppression',
                'entity_type' => 'produits',
                'entity_id' => $prodId,
                'description' => 'Produit « Télécopieur (fax) » supprimé.',
                'utilisateur_id' => 1,
                'utilisateur_nom' => 'Rojo Rakoto',
                'utilisateur_email' => 'admin@easystock.mg',
                'utilisateur_role' => 'admin',
                'created_at' => $now,
            ],
        ]);
    }

    private function seedNotifications(string $now): void
    {
        $this->insertBatch('notifications', [
            ['utilisateur_id' => 1, 'titre' => 'Produit en rupture',  'message' => 'Écran 24 pouces est en rupture de stock.',          'type' => 'alerte', 'lu' => 0, 'created_at' => $now],
            ['utilisateur_id' => 1, 'titre' => 'Produit en rupture',  'message' => 'Armoire métallique est en rupture de stock.',        'type' => 'alerte', 'lu' => 0, 'created_at' => $now],
            ['utilisateur_id' => 1, 'titre' => 'Stock faible',        'message' => 'Classeur à levier est sous le seuil minimum.',       'type' => 'alerte', 'lu' => 0, 'created_at' => $now],
            ['utilisateur_id' => 2, 'titre' => 'Bienvenue',           'message' => 'Votre compte EasyStock est prêt.',                   'type' => 'info',   'lu' => 1, 'created_at' => $now],
            ['utilisateur_id' => 2, 'titre' => 'Stock faible',        'message' => 'Café moulu 1 kg est sous le seuil minimum.',         'type' => 'alerte', 'lu' => 0, 'created_at' => $now],
        ]);
    }
}
