PRAGMA foreign_keys = ON;

-- ============================================================
-- Rôles
-- ============================================================
INSERT INTO roles (code, libelle) VALUES
    ('admin',            'Admin plateforme'),
    ('parent_principal', 'Parent principal'),
    ('coparent',         'Co-parent'),
    ('ado',              'Ado'),
    ('enfant',           'Enfant');

-- ============================================================
-- Catégories par défaut (foyer_id NULL)
-- ============================================================
INSERT INTO categories (foyer_id, nom, type) VALUES
    (NULL, 'Salaire',         'entree'),
    (NULL, 'Argent de poche', 'entree'),
    (NULL, 'Autre revenu',    'entree'),
    (NULL, 'Alimentation',    'sortie'),
    (NULL, 'Santé',           'sortie'),
    (NULL, 'Logement',        'sortie'),
    (NULL, 'Transport',       'sortie'),
    (NULL, 'Loisirs',         'sortie'),
    (NULL, 'Vacances',        'sortie'),
    (NULL, 'Scolarité',       'sortie');

-- ============================================================
-- Menu
-- ============================================================
INSERT INTO menu (parent_id, libelle, url, icone, ordre) VALUES
    (NULL, 'Tableau de bord',   '/dashboard',    'home',     1),
    (NULL, 'Foyer',             '/foyer',        'house',    2),
    (NULL, 'Membres',           '/membres',      'users',    3),
    (NULL, 'Finances',          '#',             'wallet',   4),
    (NULL, 'Liste de courses',  '/courses',      'cart',     5),
    (NULL, 'Demandes d''argent','/demandes',     'coins',    6),
    (NULL, 'Goûts',             '/gouts',        'heart',    7),
    (NULL, 'Foyers',            '/admin/foyers', 'building', 8),
    (NULL, 'Utilisateurs',      '/admin/users',  'user',     9),
    (NULL, 'Corbeille',         '/admin/corbeille', 'list',  10),
    (NULL, 'Journal',           '/admin/journal', 'journal', 11);

INSERT INTO menu (parent_id, libelle, url, icone, ordre) VALUES
    ((SELECT id FROM menu WHERE libelle = 'Finances'), 'Enveloppes',      '/enveloppes',          'folder',   1),
    ((SELECT id FROM menu WHERE libelle = 'Finances'), 'Transactions',    '/transactions',        'list',     2),
    ((SELECT id FROM menu WHERE libelle = 'Finances'), 'Catégories',      '/categories',          'tag',      3),
    ((SELECT id FROM menu WHERE libelle = 'Finances'), 'Import / export', '/transactions/import', 'download', 4);

-- ============================================================
-- Menu par rôle
-- ============================================================
WITH mr(role, menu) AS (VALUES
    ('admin', 'Tableau de bord'),
    ('admin', 'Foyers'),
    ('admin', 'Utilisateurs'),
    ('admin', 'Corbeille'),
    ('admin', 'Journal'),

    ('parent_principal', 'Tableau de bord'),
    ('parent_principal', 'Foyer'),
    ('parent_principal', 'Membres'),
    ('parent_principal', 'Finances'),
    ('parent_principal', 'Enveloppes'),
    ('parent_principal', 'Transactions'),
    ('parent_principal', 'Catégories'),
    ('parent_principal', 'Import / export'),
    ('parent_principal', 'Liste de courses'),
    ('parent_principal', 'Demandes d''argent'),
    ('parent_principal', 'Goûts'),

    ('coparent', 'Tableau de bord'),
    ('coparent', 'Foyer'),
    ('coparent', 'Membres'),
    ('coparent', 'Finances'),
    ('coparent', 'Enveloppes'),
    ('coparent', 'Transactions'),
    ('coparent', 'Catégories'),
    ('coparent', 'Import / export'),
    ('coparent', 'Liste de courses'),
    ('coparent', 'Demandes d''argent'),
    ('coparent', 'Goûts'),

    ('ado', 'Tableau de bord'),
    ('ado', 'Finances'),
    ('ado', 'Transactions'),
    ('ado', 'Demandes d''argent'),
    ('ado', 'Goûts'),

    ('enfant', 'Tableau de bord'),
    ('enfant', 'Demandes d''argent'),
    ('enfant', 'Goûts')
)
INSERT INTO menu_role (menu_id, role_id)
SELECT m.id, r.id
FROM mr
JOIN roles r ON r.code = mr.role
JOIN menu  m ON m.libelle = mr.menu;

-- ============================================================
-- Permissions d'actions
-- ============================================================
WITH p(role, ressource, action) AS (VALUES
    ('admin', 'users',   'voir'),
    ('admin', 'users',   'creer'),
    ('admin', 'users',   'modifier'),
    ('admin', 'users',   'supprimer'),
    ('admin', 'foyers',  'voir'),
    ('admin', 'foyers',  'supprimer'),
    ('admin', 'transactions', 'voir'),
    ('admin', 'transactions', 'supprimer'),
    ('admin', 'journal',      'voir'),

    ('parent_principal', 'foyers',        'voir'),
    ('parent_principal', 'foyers',        'modifier'),
    ('parent_principal', 'membres',       'voir'),
    ('parent_principal', 'membres',       'creer'),
    ('parent_principal', 'membres',       'modifier'),
    ('parent_principal', 'membres',       'supprimer'),
    ('parent_principal', 'enveloppes',    'voir'),
    ('parent_principal', 'enveloppes',    'creer'),
    ('parent_principal', 'enveloppes',    'modifier'),
    ('parent_principal', 'enveloppes',    'supprimer'),
    ('parent_principal', 'transactions',  'voir'),
    ('parent_principal', 'transactions',  'creer'),
    ('parent_principal', 'transactions',  'modifier'),
    ('parent_principal', 'transactions',  'supprimer'),
    ('parent_principal', 'categories',    'voir'),
    ('parent_principal', 'categories',    'creer'),
    ('parent_principal', 'categories',    'modifier'),
    ('parent_principal', 'categories',    'supprimer'),
    ('parent_principal', 'courses',       'voir'),
    ('parent_principal', 'courses',       'creer'),
    ('parent_principal', 'courses',       'modifier'),
    ('parent_principal', 'courses',       'supprimer'),
    ('parent_principal', 'demandes',      'voir'),
    ('parent_principal', 'demandes',      'valider'),
    ('parent_principal', 'gouts',         'voir'),
    ('parent_principal', 'gouts',         'creer'),
    ('parent_principal', 'gouts',         'modifier'),
    ('parent_principal', 'gouts',         'supprimer'),
    ('parent_principal', 'import_export', 'importer'),
    ('parent_principal', 'import_export', 'exporter'),

    ('coparent', 'foyers',        'voir'),
    ('coparent', 'membres',       'voir'),
    ('coparent', 'enveloppes',    'voir'),
    ('coparent', 'enveloppes',    'creer'),
    ('coparent', 'enveloppes',    'modifier'),
    ('coparent', 'transactions',  'voir'),
    ('coparent', 'transactions',  'creer'),
    ('coparent', 'transactions',  'modifier'),
    ('coparent', 'categories',    'voir'),
    ('coparent', 'categories',    'creer'),
    ('coparent', 'categories',    'modifier'),
    ('coparent', 'courses',       'voir'),
    ('coparent', 'courses',       'creer'),
    ('coparent', 'courses',       'modifier'),
    ('coparent', 'courses',       'supprimer'),
    ('coparent', 'demandes',      'voir'),
    ('coparent', 'demandes',      'valider'),
    ('coparent', 'gouts',         'voir'),
    ('coparent', 'gouts',         'creer'),
    ('coparent', 'gouts',         'modifier'),
    ('coparent', 'import_export', 'importer'),
    ('coparent', 'import_export', 'exporter'),

    ('ado', 'transactions', 'voir'),
    ('ado', 'transactions', 'creer'),
    ('ado', 'demandes',     'voir'),
    ('ado', 'demandes',     'creer'),
    ('ado', 'gouts',        'voir'),
    ('ado', 'gouts',        'creer'),
    ('ado', 'gouts',        'modifier'),
    ('ado', 'gouts',        'supprimer'),

    ('enfant', 'demandes', 'voir'),
    ('enfant', 'demandes', 'creer'),
    ('enfant', 'gouts',    'voir'),
    ('enfant', 'gouts',    'creer'),
    ('enfant', 'gouts',    'modifier'),
    ('enfant', 'gouts',    'supprimer')
)
INSERT INTO permissions (role_id, ressource, action)
SELECT r.id, p.ressource, p.action
FROM p
JOIN roles r ON r.code = p.role;
