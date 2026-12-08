# Jalon de fin de séance — EasyStock

Application web de gestion de stock — projet en binôme

Vue d'ensemble de tout le travail à faire : cochez une tâche quand elle est terminée.

## 1. Tâches communes

- [x] Définir la base de données (tables, colonnes, relations)
- [x] Écrire les migrations et les seeds (compte administrateur, rôles)
- [x] Définir les routes, les rôles et les règles d'accès
- [x] Définir le menu, la sidebar et la structure des pages
- [ ] Définir la charte graphique (couleurs, boutons, formulaires, tableaux)
- [x] Créer les éléments communs : fil d'Ariane, page 404, messages de succès et d'erreur, chargement, liste vide

## 2. Personne 1

### Authentification

- [x] Connexion
- [x] Inscription
- [x] Mot de passe oublié
- [x] Sessions et rôles Administrateur / Employé
- [x] Vérification des droits côté serveur

### Utilisateurs

- [x] Liste (recherche, filtres, pagination)
- [x] Détail
- [x] Ajout avec rôle
- [x] Modification et désactivation

### Produits

- [x] Liste (recherche, tri, filtres, pagination)
- [x] Détail avec historique des mouvements
- [x] Ajout
- [x] Modification
- [ ] Suppression logique
- [ ] Consultation côté employé

### Profil et paramètres

- [x] Mon profil
- [x] Modifier mon profil
- [x] Paramètres
- [x] Changer le mot de passe

## 3. Personne 2

### Catégories

- [ ] Liste (recherche, pagination)
- [ ] Ajout
- [ ] Modification

### Mouvements de stock

- [ ] Liste (recherche, filtres, tri, pagination)
- [ ] Détail d'un mouvement
- [ ] Nouvelle entrée (la quantité augmente)
- [ ] Nouvelle sortie (stock vérifié, la quantité diminue)
- [ ] Vue employé : ses mouvements et ses droits d'entrée et de sortie

### Suppression et corbeille

- [ ] Confirmation de suppression
- [ ] Corbeille
- [ ] Détail d'un élément supprimé
- [ ] Restauration
- [ ] Suppression définitive
- [ ] Journal des suppressions

### Historique

- [ ] Opérations des utilisateurs

### Tableau de bord

- [ ] Indicateurs : produits, valeur du stock, ruptures, stock faible
- [ ] Statistiques : graphiques des entrées et sorties
- [ ] Alertes avec filtre par période
- [ ] Version simplifiée pour l'employé

## 4. Intégration et tests

- [ ] Intégrer les deux parties
- [x] Tester les droits Administrateur et Employé
- [ ] Tester une sortie supérieure au stock, la restauration et la suppression définitive
- [x] Tester formulaires, listes et messages
- [ ] Corriger les erreurs

## 5. Contrôle des pages par rôle

À cocher quand la page est terminée et que son accès est vérifié pour le rôle.

### Côté administrateur (12 pages)

- [ ] Tableau de bord (Personne 2)
- [x] Produits : consulter, ajouter, modifier, supprimer (Personne 1)
- [ ] Catégories (Personne 2)
- [ ] Mouvements de stock : tous les mouvements (Personne 2)
- [ ] Commandes (Personne 2)
- [x] Utilisateurs : ajouter, modifier, désactiver, consulter (Personne 1)
- [ ] Corbeille (Personne 2)
- [ ] Historique (Personne 2)
- [x] Profil et paramètres (Personne 1)

### Côté employé (9 pages)

- [ ] Tableau de bord simplifié (Personne 2)
- [x] Produits : consultation (Personne 1)
- [x] Détail d'un produit et quantités disponibles (Personne 1)
- [ ] Mouvements de stock : ses entrées et sorties (Personne 2)
- [x] Mon profil (Personne 1)
- [x] Changer le mot de passe (Personne 1)

### Accès à bloquer pour l'employé

- [ ] Utilisateurs, catégories, commandes, corbeille et historique refusés, même en saisissant l'adresse directement
- [ ] Ajout, modification et suppression de produits refusés côté serveur
