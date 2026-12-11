PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

CREATE TABLE utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'employe' CHECK (role IN ('admin', 'employe')),
    actif INTEGER NOT NULL DEFAULT 1,
    langue TEXT NOT NULL DEFAULT 'fr',
    notifications_actives INTEGER NOT NULL DEFAULT 1,
    deleted_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    session_version INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    token_hash TEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NULL,
    user_id INTEGER NULL REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT NULL,
    deleted_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
);

CREATE TABLE produits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT NULL,
    categorie_id INTEGER NOT NULL,
    prix REAL NOT NULL DEFAULT 0 CHECK (prix >= 0),
    quantite INTEGER NOT NULL DEFAULT 0 CHECK (quantite >= 0),
    seuil_minimum INTEGER NOT NULL DEFAULT 0 CHECK (seuil_minimum >= 0),
    deleted_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT
);

CREATE TABLE mouvements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id INTEGER NOT NULL,
    utilisateur_id INTEGER NULL,
    type TEXT NOT NULL CHECK (type IN ('entree', 'sortie')),
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    commentaire TEXT NULL,
    date_mouvement DATETIME NOT NULL,
    created_at DATETIME NULL,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE TABLE fournisseurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL COLLATE NOCASE UNIQUE,
    telephone TEXT NULL,
    email TEXT NULL,
    adresse TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
);

CREATE TABLE commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NULL UNIQUE,
    fournisseur_id INTEGER NOT NULL,
    utilisateur_id INTEGER NULL,
    commentaire TEXT NULL,
    date_commande DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (fournisseur_id) REFERENCES fournisseurs(id) ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE TABLE commande_lignes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    produit_id INTEGER NULL,
    produit_nom TEXT NOT NULL,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire REAL NOT NULL DEFAULT 0 CHECK (prix_unitaire >= 0),
    mouvement_id INTEGER NULL UNIQUE,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE RESTRICT,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL,
    FOREIGN KEY (mouvement_id) REFERENCES mouvements(id) ON DELETE SET NULL
);

CREATE TABLE journal_suppressions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    table_nom TEXT NOT NULL CHECK (table_nom IN ('utilisateurs', 'categories', 'produits')),
    element_id INTEGER NOT NULL,
    element_libelle TEXT NULL,
    action TEXT NOT NULL CHECK (action IN ('suppression', 'restauration', 'suppression_definitive')),
    utilisateur_id INTEGER NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE TABLE notifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    titre TEXT NOT NULL,
    message TEXT NOT NULL,
    type TEXT NOT NULL DEFAULT 'info' CHECK (type IN ('info', 'alerte', 'succes')),
    lu INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE password_reset_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    requester_hash TEXT NOT NULL,
    created_at DATETIME NOT NULL
);

CREATE TABLE journal_activites (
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
);

CREATE TABLE migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    migration TEXT NOT NULL UNIQUE,
    batch INTEGER NOT NULL
);

CREATE INDEX idx_password_resets_email ON password_resets(email);
CREATE INDEX idx_produits_nom ON produits(nom);
CREATE INDEX idx_produits_categorie ON produits(categorie_id);
CREATE INDEX idx_mouvements_produit ON mouvements(produit_id);
CREATE INDEX idx_mouvements_date ON mouvements(date_mouvement);
CREATE INDEX idx_mouvements_type ON mouvements(type);
CREATE INDEX idx_fournisseurs_nom ON fournisseurs(nom);
CREATE INDEX idx_commandes_date ON commandes(date_commande, id);
CREATE INDEX idx_commandes_fournisseur ON commandes(fournisseur_id, date_commande);
CREATE INDEX idx_commande_lignes_commande ON commande_lignes(commande_id);
CREATE INDEX idx_journal_element ON journal_suppressions(table_nom, element_id);
CREATE INDEX idx_notifications_user ON notifications(utilisateur_id, lu);
CREATE INDEX idx_password_resets_user_id ON password_resets(user_id);
CREATE INDEX idx_password_reset_attempts_requester_created
    ON password_reset_attempts(requester_hash, created_at);
CREATE INDEX idx_journal_activites_date ON journal_activites(created_at, id);
CREATE INDEX idx_journal_activites_utilisateur
    ON journal_activites(utilisateur_id, created_at);

INSERT INTO migrations (migration, batch) VALUES
    ('001_CreateUtilisateurs', 1),
    ('002_CreatePasswordResets', 1),
    ('003_CreateCategories', 1),
    ('004_CreateProduits', 1),
    ('005_CreateMouvements', 1),
    ('006_CreateJournalSuppressions', 1),
    ('007_CreateNotifications', 1),
    ('008_HardenPasswordResetFlow', 1),
    ('009_CreateJournalActivites', 2),
    ('010_CreateFournisseursCommandes', 3),
    ('011_AddUnitPriceToCommandeLines', 4);

COMMIT;
