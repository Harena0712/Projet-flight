# EasyStock

EasyStock est une application web de gestion de stock construite avec FlightPHP. Les visiteurs peuvent consulter le catalogue et commander sans compte. Les commandes sont ensuite attribuées par un gestionnaire à un employé, qui les prépare en enregistrant les mouvements de sortie. L’application comprend aussi des espaces administrateur, gestionnaire et employé, la gestion des produits et mouvements, et la réception des commandes fournisseurs.

## Démarrage rapide

### Prérequis

- PHP 7.4 ou supérieur, avec les extensions PDO, PDO SQLite et JSON
- Composer

Depuis la racine du projet :

Si `app/config/config.php` n'existe pas, créez-le à partir du modèle :

```bash
cp app/config/config_sample.php app/config/config.php
```

Puis installez les dépendances, appliquez les migrations manquantes et démarrez le serveur :

```bash
composer install
php migrate.php migrate
composer start
```

Ouvrez ensuite [http://localhost:8000](http://localhost:8000). Le script `composer start` lance le serveur PHP intégré avec `public/` comme racine web.

Le dépôt contient déjà `app/database/database.sqlite`, avec les migrations et les données de démonstration. La commande `migrate` applique uniquement les migrations manquantes et ne réinitialise pas les données.

La page d’accueil `/` ouvre la boutique publique. Le panier est conservé dans la session du visiteur, puis la commande validée est enregistrée pour apparaître dans **Gestionnaire → Commandes clients**. Le gestionnaire l’attribue à un employé. Le tableau de bord et le menu de l’employé affichent un compteur des commandes qui lui sont attribuées et restent à traiter. L’employé démarre leur préparation, puis crée les mouvements de sortie pour les marquer comme traitées. Les statuts du traitement suivent le parcours `en_attente` → `assignee` → `en_preparation` → `traitee`.

Le tableau de bord administrateur présente également la valeur estimée du stock, les commandes clients ouvertes, l’évolution des commandes fournisseurs et clients, ainsi que les recettes estimées des commandes clients traitées. Les recettes sont calculées à partir des prix et quantités des commandes; l’application ne suit pas encore les paiements. Le tableau de bord du gestionnaire reprend le même design et met en avant les commandes à attribuer, les commandes en cours, les commandes traitées dans la journée, l’effectif employé actif et l’évolution des commandes clients.

Le gestionnaire dispose aussi des pages d’administration liées au stock, aux catégories, aux commandes reçues, aux fournisseurs, aux clients, à la corbeille et à l’historique. La gestion des utilisateurs et des rôles reste réservée à l’administrateur.

Les inscriptions se font depuis `/inscription` et reçoivent automatiquement le rôle employé ; aucune approbation d’administrateur n’est requise. Le compte est activé dès la confirmation de l’adresse e-mail. Les administrateurs peuvent ensuite gérer les rôles depuis la liste des utilisateurs. Les changements d’adresse e-mail restent en attente jusqu’à confirmation de la nouvelle adresse. Les comptes déjà présents avant la migration sont considérés comme vérifiés afin de préserver leur accès.

Si le port 8000 est déjà utilisé, lancez le serveur sur un autre port :

```bash
php -S localhost:8001 -t public
```

Puis ouvrez [http://localhost:8001](http://localhost:8001). Arrêtez le serveur avec `Ctrl+C`.

## Base SQLite et données de démonstration

La base est stockée dans `app/database/database.sqlite`. La connexion PDO et l'activation des clés étrangères SQLite sont configurées dans `app/config/services.php`. Le fichier de base et son dossier doivent être accessibles en écriture par PHP.

Les fichiers SQL à la racine permettent aussi de créer une base SQLite vierge avec le schéma et les données de démonstration :

```bash
sqlite3 app/database/database.sqlite < schema.sql
sqlite3 app/database/database.sqlite < seed.sql
```

Exécutez-les dans cet ordre, uniquement sur une base vide. `schema.sql` crée les tables, les index et enregistre les migrations appliquées; `seed.sql` ajoute les comptes et données de démonstration. La commande `php migrate.php migrate` reste recommandée pour une base de projet existante.

Le jeu de démonstration contient :

- 5 catégories actives et 1 catégorie supprimée
- 16 produits actifs et 1 produit supprimé
- 135 mouvements de stock, dont 4 liés à 2 commandes de démonstration
- 2 fournisseurs de démonstration et 2 commandes reçues de 2 lignes chacune
- 2 produits en rupture et 4 produits sous leur seuil minimum
- 5 notifications et des entrées dans les journaux d’activité et de suppressions

### Réception des commandes fournisseurs

Depuis **Commandes reçues**, un utilisateur authentifié peut saisir un fournisseur et une ou plusieurs lignes de produits avec les quantités réceptionnées. Un nouveau fournisseur est enregistré automatiquement s’il n’existe pas encore. La réception, les augmentations de stock, les mouvements d’entrée et les lignes de commande sont enregistrés dans une même transaction; une erreur annule l’ensemble de l’opération. La liste des fournisseurs est accessible aux administrateurs et aux gestionnaires.

Chaque ligne mémorise aussi son prix unitaire au moment de la réception, prérempli avec le prix du produit mais modifiable. Le total de la commande est calculé à partir des prix et quantités enregistrés et reste indépendant des changements ultérieurs du prix catalogue.

La page **Historique** liste pour les administrateurs et les gestionnaires les mouvements de stock, créations, modifications, suppressions et changements de paramètres, avec l’auteur et la date. Les connexions et déconnexions n’y sont pas enregistrées. La migration `009_CreateJournalActivites` importe les mouvements et suppressions déjà enregistrés; les autres modifications passées ne peuvent pas être reconstituées.

### Commandes de base de données

À exécuter depuis la racine du projet :

```bash
php migrate.php migrate                 # applique les migrations manquantes
php migrate.php seed                    # ajoute DemoSeeder (base vide ou préparée)
php migrate.php seed NomDuSeeder        # lance un seeder précis
php migrate.php rollback                # annule le dernier lot de migrations
php migrate.php fresh                   # supprime toutes les tables
php migrate.php refresh                 # réinitialise, migre et lance DemoSeeder
```

`seed` ajoute des données et n'est pas destiné à être relancé sur une base déjà remplie. `fresh` et `refresh` suppriment les tables et leurs données : ne les exécutez pas sur une base à conserver.

### Comptes de démonstration

Ces comptes sont réservés au développement et aux tests ; changez-les avant tout déploiement.

| Rôle | Adresse e-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@easystock.mg` | `admin123` |
| Gestionnaire | `gestionnaire@easystock.mg` | `gestionnaire123` |
| Employé | `sitraka@easystock.mg` | `employe123` |
| Employé | `tiana@easystock.mg` | `employe123` |
| Employé inactif | `miora@easystock.mg` | `employe123` |

Le compte inactif ne peut pas se connecter.

### Exemple de connexion SQLite dans Flight

La connexion est déjà enregistrée dans `app/config/services.php`. Sa configuration actuelle est :

```php
Flight::register('db', PDO::class, [
    'sqlite:' . __DIR__ . '/../database/database.sqlite',
], function (PDO $pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON');
});
```

## Technologies

- **PHP 7.4+** et **FlightPHP 3** pour le serveur, le routage et le rendu des vues
- **PDO SQLite** pour l'accès aux données
- **Composer** pour les dépendances PHP
- **HTML, CSS et JavaScript** pour l'interface, avec les fichiers Bootstrap fournis dans `public/`
- **Tracy** pour le débogage et la journalisation en développement

Les évolutions de schéma sont gérées par des migrations PHP dans `app/database/migrations/`; les données de démonstration sont créées par `DemoSeeder`.

Les migrations `013_AddApplicationStatus` et `014_CreateClientRecords` ajoutent le statut de candidature et les fiches clients liées aux commandes sans réinitialiser la base. Pour les e-mails de vérification comme pour la réinitialisation de mot de passe, configurez `password_reset.base_url` et `password_reset.from_email` dans `app/config/config.php`. En local, le lien de test est affiché dans l’application ; en production, une URL HTTPS et un transport `mail()` fonctionnel sont requis.

## Architecture du projet

```text
.
├── app/
│   ├── config/          # Démarrage Flight, routes, services et configuration
│   ├── controllers/     # Traitement des pages et des requêtes API
│   ├── middlewares/     # Authentification, rôles et en-têtes de sécurité
│   ├── models/          # Accès aux utilisateurs, produits, mouvements, etc.
│   ├── views/           # Vues PHP pour les espaces admin et employé
│   └── database/
│       ├── migrations/  # Évolutions versionnées du schéma
│       ├── seeds/       # Données de démonstration
│       └── database.sqlite
├── public/
│   ├── index.php        # Point d'entrée web et racine du serveur
│   ├── css/             # Styles et Bootstrap
│   ├── js/              # Scripts de l'interface
│   └── img/
├── migrate.php          # Commandes CLI pour migrations et seeds
├── schema.sql           # Schéma SQLite complet
├── seed.sql             # Données de démonstration SQL
├── composer.json        # Dépendances et commande composer start
└── README.md
```

### Parcours d'une requête

`public/index.php` charge `app/config/bootstrap.php`, qui initialise Flight, les services et les routes. Les routes publiques et protégées sont définies dans `app/config/routes.php`; les routes protégées passent par les middlewares d'authentification et de sécurité. Les contrôleurs coordonnent les modèles et les vues PHP, tandis que les fichiers statiques sont servis depuis `public/`.

## Réinitialisation du mot de passe

Le formulaire **Mot de passe oublié** renvoie toujours une réponse neutre. Pour un compte actif, l'application crée un jeton à usage unique, enregistré sous forme hachée et valable 30 minutes. Les demandes sont limitées à cinq par heure et par adresse IP. Le nouveau mot de passe doit contenir au moins 8 caractères.

En local, configurez `password_reset.base_url` dans `app/config/config.php` avec une URL `http://localhost`, `http://127.0.0.1` ou `http://[::1]`. Si la requête provient aussi de la machine locale, le lien de test est affiché dans l'application au lieu d'être envoyé par e-mail.

Pour un déploiement, configurez une URL HTTPS et une adresse `password_reset.from_email` autorisée par le serveur de messagerie. PHP doit pouvoir envoyer les e-mails avec `mail()`; en production, utilisez un transport fiable et configurez SPF/DKIM pour le domaine expéditeur.
