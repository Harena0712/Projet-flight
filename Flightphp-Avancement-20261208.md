# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Harena0712 |
| ETU 1 (numéro étudiant du membre 1) | ETU004293 |
| Membre 2 (user git) | brandon0638 |
| ETU 2 (numéro étudiant du membre 2) | ETU004255 |
| Contexte choisi (gargote, papeterie, autre) | gestion de stock |
| Nom du projet | EasyStock |
| Adresse du dépôt Git | https://github.com/Harena0712/Projet-flight |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [ ] Les clients : liste, détail, création, modification et suppression avec confirmation
- [ ] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** La gestion des clients n'existe pas dans EasyStock encore. Il y a `schema.sql` et `seed.sql`, mais pas de creation de base a partir des ces fichier sql

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé (fonctionnalités présentes, tests non documentés) | Non documentée |
| 2 | Commandes et lignes de commande | Bloqué (hors périmètre : EasyStock gère les mouvements de stock) | Non applicable |
| 3 | Tri, recherche et filtres | En cours (fonctionnalités partielles, vérifications restantes) | Non documentée |
| 4 | Formulaires complets | En cours (validations présentes, essais non documentés) | Non documentée |
| 5 | Suppression logique et suppression définitive | En cours (produits, droits à vérifier) | Non documentée |
| 6 | Tableau de bord | En cours (indicateurs de stock et de commandes reçues; vérifications globales restantes) | 2026-12-11 |
| 7 | Profil et paramètres | En cours (fonctions présentes, test du rôle à réaliser) | Non documentée |
| 8 | Navigation et retours à l'utilisateur | En cours (vérifications manuelles à réaliser) | Non documentée |
| 9 | Design finalisé | En cours (contraste et tests utilisateurs non documentés) | Non documentée |
| 10 | Jalon final et démonstration | En cours (scénario de démonstration non vérifié) | Non documentée |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | Non documentée | À renseigner (ETU non fournis) |
| Liste des produits avec leur catégorie | [x] | Non documentée | À renseigner (ETU non fournis) |
| Détail d'un produit | [ ] | Non vérifiée | À renseigner (ETU non fournis) |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | Non documentée | À renseigner (ETU non fournis) |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [ ] | Non vérifiée | À renseigner (ETU non fournis) |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**
6
Le schéma relie les produits à leur catégorie et impose des valeurs non négatives pour les prix et les quantités. Une catégorie liée à des produits ne peut pas être supprimée physiquement. Les détails des clés étrangères et leur comportement doivent être validés par le binôme avant remise.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [ ] | Non applicable | À renseigner (ETU non fournis) |
| Création d'une commande avec plusieurs lignes | [ ] | Non applicable | À renseigner (ETU non fournis) |
| Prix unitaire copié dans la ligne (`unit_price`) | [ ] | Non applicable | À renseigner (ETU non fournis) |
| Total de la commande recalculé à chaque modification des lignes | [ ] | Non applicable | À renseigner (ETU non fournis) |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [ ] | Non applicable | À renseigner (ETU non fournis) |
| Liste et détail d'une commande avec le client et les lignes | [ ] | Non applicable | À renseigner (ETU non fournis) |
| Un utilisateur ne modifie que ses propres commandes | [ ] | Non applicable | À renseigner (ETU non fournis) |
| Annulation d'une commande par le gestionnaire | [ ] | Non applicable | À renseigner (ETU non fournis) |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total est calculé en additionnant, pour chaque ligne, le prix unitaire multiplié par la quantité reçue.
Le prix unitaire est enregistré dans la ligne au moment de la réception, même s'il est modifié par rapport au prix catalogue.
Cette copie conserve le prix réellement payé et garantit que le total historique ne change pas si le prix du produit évolue ensuite.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Non réalisé : il n'existe pas de commandes dans ce dépôt. La règle d'accès d'un employé à ses propres mouvements n'a pas été confirmée lors de l'examen.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [ ] | Non vérifié | À renseigner (ETU non fournis) |
| Recherche textuelle avec délai de déclenchement | [ ] | Non vérifié | À renseigner (ETU non fournis) |
| Filtres (statut, date, catégorie) | [ ] | Non applicable tel quel (produits et mouvements ont d'autres filtres) | À renseigner (ETU non fournis) |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [ ] | Non vérifié | À renseigner (ETU non fournis) |
| Message clair quand aucun résultat ne correspond | [ ] | Non vérifié pour ces listes | À renseigner (ETU non fournis) |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

La page Stock envoie la recherche, la catégorie et l'état du stock dans les paramètres GET de `/api/produits`.
Le contrôleur valide ces paramètres puis les transmet au modèle `Produit`, qui construit les conditions de recherche, catégorie et quantité.
Le modèle exécute une requête SQL préparée avec les paramètres liés, puis renvoie les résultats paginés à la page.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Non réalisé ou non documenté.

---

## Étape 4 : Formulaires complets

- [ ] Message d'erreur affiché près du champ concerné
- [ ] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Catégorie | Nom obligatoire, unique et limité à 100 caractères. | Les règles serveur existent; le texte et l'emplacement des messages dans l'interface restent à vérifier. |
| Produit | Catégorie existante; prix et quantités non négatifs. | Les règles serveur existent; le texte et l'emplacement des messages dans l'interface restent à vérifier. |
| Mouvement | Quantité strictement positive; une sortie ne peut pas dépasser le stock disponible. | Les règles serveur existent; le texte et l'emplacement des messages dans l'interface restent à vérifier. |
| Profil / mot de passe | Mot de passe d'au moins 8 caractères; ancien mot de passe vérifié lors du changement. | Les règles serveur existent; le texte et l'emplacement des messages dans l'interface restent à vérifier. |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Les produits sont supprimés logiquement avec `deleted_at` et peuvent être gérés depuis la corbeille. La suppression définitive supprime aussi les mouvements associés dans une transaction. Le caractère strictement réservé à l'administrateur n'a pas été vérifié et reste à confirmer.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 2026-12-11 : nombre de commandes reçues aujourd'hui (UTC) | À renseigner (ETU non fournis) |
| Chiffre d'affaires | [ ] | Non suivi : les commandes enregistrées sont des réceptions d'achat, pas des ventes | À renseigner (ETU non fournis) |
| Commandes en attente | [ ] | Non applicable : une commande est enregistrée lors de sa réception; aucun état « en attente » n'existe | À renseigner (ETU non fournis) |
| Choix de la période | [x] | 2026-12-11 : 7, 30 ou 90 derniers jours | À renseigner (ETU non fournis) |
| Graphique d'évolution adapté à la donnée | [x] | 2026-12-11 : barres verticales, nombre de commandes reçues par jour | À renseigner (ETU non fournis) |
| Totaux identiques à ceux des listes | [ ] | Comparaison du total de la période avec la liste des commandes non vérifiée | À renseigner (ETU non fournis) |

**Type de graphique choisi et justification :** Graphique en barres verticales : chaque barre représente le nombre de commandes reçues pour une journée. Ce format facilite la comparaison des journées et rend les variations visibles sur une période de 7, 30 ou 90 jours.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
-- Indicateurs généraux du stock
SELECT
    COUNT(*) AS total_produits,
    COALESCE(SUM(quantite), 0) AS quantite_totale,
    SUM(CASE WHEN quantite = 0 THEN 1 ELSE 0 END) AS produits_rupture,
    SUM(
        CASE
            WHEN quantite > 0 AND quantite <= seuil_minimum
            THEN 1 ELSE 0
        END
    ) AS produits_faibles
FROM produits
WHERE deleted_at IS NULL;

-- Nombre de commandes reçues aujourd'hui (bornes UTC liées en paramètres)
SELECT COUNT(*)
FROM commandes
WHERE date_commande >= :today
  AND date_commande < :tomorrow;

-- Nombre de commandes reçues par jour sur la période choisie.
-- :start_date est inclusif; :end_date (demain) est exclusif.
SELECT DATE(date_commande) AS jour, COUNT(*) AS total
FROM commandes
WHERE date_commande >= :start_date
  AND date_commande < :end_date
GROUP BY DATE(date_commande);
```


## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [ ] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Non réalisé. Le formulaire de profil n'affiche pas de champ rôle, mais la tentative de modification par requête n'a pas été testée.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [ ] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Aucun test de navigation/rafraîchissement n'est documenté. Des fils d'Ariane, messages, états vides et indicateurs de chargement existent sur plusieurs écrans; leur présence sur tous les parcours reste à vérifier.

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : non mesurée)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Non renseigné : aucun essai par une personne extérieure au binôme n'est documenté. Le contraste mesuré et l'affichage sur téléphone restent également à tester.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : https://github.com/Harena0712/Projet-flight/commit/47471e5a612b36d10820a01ce4f0dc941e09d9f0**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Analyse/adaptation du suivi | Copilot (assistant IA) | Examiner EasyStock et adapter les réponses du document sans inventer de validations | Lecture du document et des éléments du dépôt; aucune suite de tests exécutée | Remplacement des champs inconnus par « à renseigner », « non vérifié » ou « non applicable »; aucune modification de code |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Le modèle initial du document décrit des clients et des commandes, absents d'EasyStock. La comparaison avec le schéma et les contrôleurs a permis de repérer ce décalage; les lignes concernées restent non cochées et sont signalées comme non applicables, au lieu d'inventer une implémentation.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

À valider par le binôme : une transaction regroupe la mise à jour du stock et l'enregistrement du mouvement; si une opération échoue, les changements ne doivent pas être partiellement conservés. La suppression définitive des produits supprime aussi les mouvements associés dans une transaction.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | Non mesurée | Analyse du dépôt et renseignement de ce suivi à partir des éléments vérifiables | Compléter les identités, confirmer les fonctionnalités et réaliser les essais manuels | Le modèle de suivi concerne commandes/clients alors que le projet est une gestion de stock |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | À renseigner par le binôme; les contributions individuelles ne se déduisent pas du dépôt |
| Membre 2 (ETU 2) | À renseigner par le binôme; les contributions individuelles ne se déduisent pas du dépôt |

---

## Bilan du binôme

**Points réussis :** EasyStock comporte une authentification, des rôles et une protection de routes, la gestion des produits et catégories, les mouvements de stock, une corbeille de produits, un profil et un tableau de bord orienté stock.

**Difficultés principales du projet :** Le modèle de suivi fourni porte sur des commandes et des clients, fonctionnalités qui ne correspondent pas au périmètre du dépôt. Les dates, contributions individuelles et résultats des tests doivent être confirmés par le binôme.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** À valider par le binôme : les routes protégées contrôlent l'accès selon le rôle; les données envoyées par les formulaires doivent être validées côté serveur; les opérations qui modifient plusieurs données liées gagnent à être regroupées dans une transaction.

**Points à reprendre avec l'enseignant :** Confirmer si le projet EasyStock peut être évalué avec ce modèle de suivi ou s'il faut adapter les étapes commandes/clients aux fonctionnalités de stock.
