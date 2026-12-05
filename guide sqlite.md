# EasyStock — base de données SQLite

Décompresse ce zip **à la racine de ton projet Flight** (là où se trouve `index.php`).

```
migrate.php
app/database/
├── database.sqlite      ← déjà migrée et remplie de données de test
├── Migration.php
├── Seeder.php
├── migrations/          (7 migrations)
└── seeds/DemoSeeder.php
```

## Commandes

```bash
php migrate.php migrate     # crée les tables manquantes
php migrate.php seed        # insère les données de test (DemoSeeder)
php migrate.php rollback    # annule le dernier lot
php migrate.php fresh       # supprime toutes les tables
php migrate.php refresh     # fresh + migrate + seed (reset complet)
```

## Comptes de test

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | admin@easystock.mg | admin123 |
| Employé | sitraka@easystock.mg | employe123 |
| Employé | tiana@easystock.mg | employe123 |
| Employé (compte inactif) | miora@easystock.mg | employe123 |

## Données de test

- 5 catégories, 16 produits actifs, 131 mouvements sur 60 jours
- 2 produits en rupture, 4 en stock faible
- 1 produit et 1 catégorie dans la corbeille, avec entrées dans le journal
- 5 notifications

## Connexion dans Flight

```php
Flight::register('db', PDO::class, ['sqlite:' . __DIR__ . '/app/database/database.sqlite'], function (PDO $pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
});
```

Le fichier `.sqlite` et son dossier doivent être accessibles en écriture par le serveur web.
