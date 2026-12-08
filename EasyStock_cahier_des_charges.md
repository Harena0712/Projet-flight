# Cahier des charges — EasyStock

Application web de gestion de stock — projet réalisé en binôme

## 1. Objectif

EasyStock centralise le suivi des produits et des mouvements de stock (entrées et sorties), avec deux rôles (Administrateur, Employé), des alertes de rupture et une corbeille pour sécuriser les suppressions. C'est une seule application web avec deux interfaces selon le rôle.

## 2. Rôles et droits

| Fonctionnalité | Administrateur | Employé |
|---|:---:|:---:|
| Tableau de bord | Oui | Oui (simplifié) |
| Consulter produits | Oui | Oui |
| Gérer produits, catégories | Oui | Non |
| Enregistrer entrées et sorties | Oui | Selon autorisation |
| Consulter les mouvements | Tous | Les siens |
| Gérer utilisateurs, corbeille, historique | Oui | Non |
| Modifier son profil et son mot de passe | Oui | Oui |

## 3. Fonctionnalités

| Module | Pages et exigences |
|---|---|
| Authentification | Connexion, inscription, mot de passe oublié (réinitialisation sécurisée). |
| Tableau de bord | Nombre de produits, valeur du stock, ruptures, stock faible ; graphiques des entrées/sorties ; alertes avec filtre par période. |
| Produits | Liste (recherche, tri, filtres, pagination), détail avec historique, ajout, modification (nom, description, catégorie, prix, quantité initiale, seuil minimum). |
| Catégories | Liste, ajout, modification. |
| Mouvements | Liste, détail, nouvelle entrée, nouvelle sortie. |
| Utilisateurs | Liste, détail, ajout, modification, désactivation, attribution du rôle. |
| Suppression et corbeille | Confirmation, suppression logique, restauration, suppression définitive, journal des suppressions. |
| Profil et paramètres | Voir et modifier son profil, paramètres, changement de mot de passe (ancien mot de passe vérifié). |
| Navigation et retour | Menu selon le rôle, fil d'Ariane, page 404, messages de succès et d'erreur, chargement, listes vides, notifications. |

## 4. Règles métier

- Une entrée augmente la quantité en stock, une sortie la diminue.
- Une sortie supérieure au stock disponible est refusée.
- Le mouvement et la mise à jour de la quantité s'enregistrent dans une même transaction.
- Chaque mouvement garde le produit, le type, la quantité, la date et l'utilisateur.

## 5. Exigences non fonctionnelles

- Mots de passe hachés, jamais en clair.
- Droits vérifiés côté serveur, pas seulement en masquant les boutons.
- Formulaires validés côté client et côté serveur, sans double soumission.
- Listes avec recherche, tri, filtres, pagination et message si vide.

## 6. Contraintes techniques

PHP avec Flight, SQLite uniquement, schéma géré par migrations (up/down) et données initiales par seeds.

## 7. Répartition du travail

### Personne 1

- Authentification, sessions et gestion des rôles.
- Gestion des utilisateurs.
- Gestion et consultation des produits.
- Profil, mot de passe et paramètres.

### Personne 2

- Gestion des catégories.
- Mouvements de stock : entrées, sorties et consultation.
- Corbeille, restauration, suppression définitive et journal des suppressions.
- Historique des opérations.
- Tableau de bord, statistiques et alertes pour les deux rôles.

### Travail commun

- Base de données, interface, navigation et charte graphique.
- Vérification des droits côté serveur.
- Intégration des modules, tests des fonctionnalités et correction des erreurs.

## 8. Déroulement

1. Définir ensemble la base de données, les routes, les rôles et les règles d'accès.
2. Développer les modules en parallèle.
3. Intégrer les deux parties.
4. Tester chaque module et corriger.
