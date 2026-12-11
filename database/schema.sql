PRAGMA foreign_keys = ON;

-- ============================================================
-- Authentification, rôles, foyers
-- ============================================================

CREATE TABLE roles (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    code        TEXT NOT NULL UNIQUE,   -- admin, parent_principal, coparent, ado, enfant
    libelle     TEXT NOT NULL
);

CREATE TABLE users (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    nom               TEXT NOT NULL,
    email             TEXT NOT NULL UNIQUE,
    pending_email     TEXT,                   -- nouvelle adresse en attente de vérification
    password          TEXT NOT NULL,          -- hash généré par password_hash()
    role_id           INTEGER NOT NULL REFERENCES roles(id),
    actif             INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    email_verified_at DATETIME,               -- NULL tant que l'adresse n'est pas confirmée
    created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Langue et notifications, propres à chaque compte
CREATE TABLE user_preferences (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id       INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    langue        TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Jetons de réinitialisation : empreinte uniquement, à usage unique et à durée limitée
CREATE TABLE password_reset_tokens (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash  TEXT NOT NULL UNIQUE,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME
);

-- Journal des actions sensibles : aucune donnée secrète (mot de passe, jeton)
CREATE TABLE audit_logs (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id       INTEGER REFERENCES users(id) ON DELETE SET NULL,
    acteur_nom    TEXT,               -- copie du nom au moment de l'action
    acteur_email  TEXT,               -- copie de l'adresse, y compris pour un échec de connexion
    action        TEXT NOT NULL,      -- connexion_echec, suppression_transaction, ...
    cible_type    TEXT,               -- users, foyers, transactions, membres
    cible_id      INTEGER,
    details       TEXT,               -- métadonnées courtes, sans secret
    ip            TEXT,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Jetons de vérification d'adresse : l'adresse visée est conservée avec le jeton
CREATE TABLE email_verification_tokens (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    email       TEXT NOT NULL,
    token_hash  TEXT NOT NULL UNIQUE,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME
);

CREATE TABLE foyers (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT NOT NULL,
    devise      TEXT NOT NULL DEFAULT 'Ar',
    nb_adultes  INTEGER NOT NULL DEFAULT 1 CHECK (nb_adultes >= 1),
    nb_enfants  INTEGER NOT NULL DEFAULT 0 CHECK (nb_enfants >= 0),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Lien entre un utilisateur et son foyer (l'admin plateforme n'a pas de ligne ici)
CREATE TABLE membres (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id         INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    foyer_id        INTEGER NOT NULL REFERENCES foyers(id) ON DELETE CASCADE,
    date_naissance  DATE,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Menu et autorisations (pilotés par la base)
-- ============================================================

CREATE TABLE menu (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    parent_id   INTEGER REFERENCES menu(id) ON DELETE CASCADE,  -- NULL = entrée de premier niveau
    libelle     TEXT NOT NULL,
    url         TEXT NOT NULL,          -- '#' pour une entrée qui sert uniquement de groupe
    icone       TEXT,
    ordre       INTEGER NOT NULL DEFAULT 0,
    actif       INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

CREATE TABLE menu_role (
    menu_id     INTEGER NOT NULL REFERENCES menu(id) ON DELETE CASCADE,
    role_id     INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    PRIMARY KEY (menu_id, role_id)
);

CREATE TABLE permissions (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    role_id     INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    ressource   TEXT NOT NULL,          -- ex. transactions, enveloppes, demandes
    action      TEXT NOT NULL,          -- voir, creer, modifier, supprimer, valider, importer, exporter
    UNIQUE (role_id, ressource, action)
);

-- ============================================================
-- Gestion financière
-- ============================================================

-- foyer_id NULL = catégorie par défaut, disponible pour tous les foyers
CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    foyer_id    INTEGER REFERENCES foyers(id) ON DELETE CASCADE,
    nom         TEXT NOT NULL,
    type        TEXT NOT NULL CHECK (type IN ('entree', 'sortie')),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE enveloppes (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    foyer_id      INTEGER NOT NULL REFERENCES foyers(id) ON DELETE CASCADE,
    nom           TEXT NOT NULL,        -- ex. Santé, Vacances, Courses
    budget_prevu  REAL NOT NULL DEFAULT 0 CHECK (budget_prevu >= 0),
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (foyer_id, nom)
);

-- Une seule table pour tous les mouvements d'argent :
--  * enveloppe_id renseigné : mouvement d'une enveloppe du foyer
--  * membre_id renseigné    : mouvement de l'argent de poche d'un enfant ou d'un ado
CREATE TABLE transactions (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    foyer_id          INTEGER NOT NULL REFERENCES foyers(id) ON DELETE CASCADE,
    type              TEXT NOT NULL CHECK (type IN ('entree', 'sortie')),
    montant           REAL NOT NULL CHECK (montant > 0),
    frequence         TEXT NOT NULL DEFAULT 'ponctuelle'
                      CHECK (frequence IN ('ponctuelle', 'hebdomadaire', 'mensuelle')),
    description       TEXT,
    date_transaction  DATE NOT NULL,
    enveloppe_id      INTEGER REFERENCES enveloppes(id) ON DELETE SET NULL,
    categorie_id      INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    membre_id         INTEGER REFERENCES membres(id) ON DELETE SET NULL,
    auteur_id         INTEGER NOT NULL REFERENCES users(id),
    demande_id        INTEGER REFERENCES demandes_argent(id) ON DELETE SET NULL,
    created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
    deleted_at        DATETIME            -- suppression logique (corbeille admin)
);

CREATE TABLE demandes_argent (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    foyer_id         INTEGER NOT NULL REFERENCES foyers(id) ON DELETE CASCADE,
    membre_id        INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
    montant          REAL NOT NULL CHECK (montant > 0),
    motif            TEXT NOT NULL,
    statut           TEXT NOT NULL DEFAULT 'en_attente'
                     CHECK (statut IN ('en_attente', 'accepte', 'refuse')),
    commentaire      TEXT,              -- réponse du parent
    traite_par       INTEGER REFERENCES users(id),
    date_traitement  DATETIME,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Une ligne par changement de statut : création puis acceptation ou refus
CREATE TABLE demande_statut_historique (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    demande_id     INTEGER NOT NULL REFERENCES demandes_argent(id) ON DELETE CASCADE,
    ancien_statut  TEXT,               -- NULL à la création de la demande
    nouveau_statut TEXT NOT NULL CHECK (nouveau_statut IN ('en_attente', 'accepte', 'refuse')),
    user_id        INTEGER REFERENCES users(id) ON DELETE SET NULL,
    commentaire    TEXT,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Alimentation
-- ============================================================

CREATE TABLE gouts (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    membre_id   INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
    aliment     TEXT NOT NULL,
    avis        TEXT NOT NULL CHECK (avis IN ('aime', 'pas_aime', 'allergie')),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (membre_id, aliment)
);

CREATE TABLE liste_courses (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    foyer_id      INTEGER NOT NULL REFERENCES foyers(id) ON DELETE CASCADE,
    semaine_debut DATE NOT NULL,        -- lundi de la semaine concernée
    article       TEXT NOT NULL,
    quantite      REAL NOT NULL DEFAULT 1 CHECK (quantite > 0),
    prix_estime   REAL NOT NULL DEFAULT 0 CHECK (prix_estime >= 0),
    achete        INTEGER NOT NULL DEFAULT 0 CHECK (achete IN (0, 1)),
    ajoute_par    INTEGER NOT NULL REFERENCES users(id),
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Vues : les soldes sont calculés, jamais stockés
-- ============================================================

CREATE VIEW v_solde_enveloppes AS
SELECT
    e.id,
    e.foyer_id,
    e.nom,
    e.budget_prevu,
    COALESCE(SUM(CASE WHEN t.type = 'entree' THEN t.montant END), 0) AS total_entrees,
    COALESCE(SUM(CASE WHEN t.type = 'sortie' THEN t.montant END), 0) AS total_sorties,
    COALESCE(SUM(CASE WHEN t.type = 'entree' THEN t.montant ELSE -t.montant END), 0) AS solde
FROM enveloppes e
LEFT JOIN transactions t ON t.enveloppe_id = e.id AND t.deleted_at IS NULL
GROUP BY e.id;

CREATE VIEW v_solde_membres AS
SELECT
    m.id AS membre_id,
    m.foyer_id,
    COALESCE(SUM(CASE WHEN t.type = 'entree' THEN t.montant ELSE -t.montant END), 0) AS solde
FROM membres m
LEFT JOIN transactions t ON t.membre_id = m.id AND t.deleted_at IS NULL
GROUP BY m.id;

-- ============================================================
-- Index
-- ============================================================

CREATE INDEX idx_users_role          ON users(role_id);
CREATE INDEX idx_password_reset_user_created ON password_reset_tokens(user_id, created_at);
CREATE INDEX idx_email_verif_user_created  ON email_verification_tokens(user_id, created_at);
CREATE INDEX idx_membres_foyer       ON membres(foyer_id);
CREATE INDEX idx_menu_parent         ON menu(parent_id, ordre);
CREATE INDEX idx_trans_foyer_date    ON transactions(foyer_id, date_transaction);
CREATE INDEX idx_trans_enveloppe     ON transactions(enveloppe_id);
CREATE INDEX idx_trans_membre        ON transactions(membre_id);
CREATE INDEX idx_trans_supprimees    ON transactions(deleted_at);
CREATE INDEX idx_demandes_statut     ON demandes_argent(foyer_id, statut);
CREATE INDEX idx_hist_demande        ON demande_statut_historique(demande_id, created_at);
CREATE INDEX idx_audit_created       ON audit_logs(created_at);
CREATE INDEX idx_audit_action        ON audit_logs(action, created_at);
CREATE INDEX idx_audit_user          ON audit_logs(user_id, created_at);
CREATE INDEX idx_courses_semaine     ON liste_courses(foyer_id, semaine_debut);
