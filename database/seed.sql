-- ============================================================
-- PartaColoc : données d'exemple
-- Tous les comptes ont le mot de passe : demo1234
-- ============================================================
USE partacoloc;

INSERT INTO users (id, nom, email, mot_de_passe) VALUES
(1,  'Youssef', 'youssef@demo.tn', '$2y$10$oyWI3m5BkWV2UeH2kKziHuwBc0DkQJeei0zGz6t/A1vB5OCRe7PY6'),
(2,  'Amine',   'amine@demo.tn',   '$2y$10$oyWI3m5BkWV2UeH2kKziHuwBc0DkQJeei0zGz6t/A1vB5OCRe7PY6'),
(3,  'Sarra',   'sarra@demo.tn',   '$2y$10$oyWI3m5BkWV2UeH2kKziHuwBc0DkQJeei0zGz6t/A1vB5OCRe7PY6'),
(4,  'Mehdi',   'mehdi@demo.tn',   '$2y$10$oyWI3m5BkWV2UeH2kKziHuwBc0DkQJeei0zGz6t/A1vB5OCRe7PY6'),
(5,  'Ines',    'ines@demo.tn',    '$2y$10$oyWI3m5BkWV2UeH2kKziHuwBc0DkQJeei0zGz6t/A1vB5OCRe7PY6'),
(6,  'Karim',   'karim@demo.tn',   '$2y$10$oyWI3m5BkWV2UeH2kKziHuwBc0DkQJeei0zGz6t/A1vB5OCRe7PY6'),
(7,  'Nour',    'nour@demo.tn',    '$2y$10$oyWI3m5BkWV2UeH2kKziHuwBc0DkQJeei0zGz6t/A1vB5OCRe7PY6'),
(8,  'Walid',   'walid@demo.tn',   '$2y$10$oyWI3m5BkWV2UeH2kKziHuwBc0DkQJeei0zGz6t/A1vB5OCRe7PY6'),
(9,  'Rim',     'rim@demo.tn',     '$2y$10$oyWI3m5BkWV2UeH2kKziHuwBc0DkQJeei0zGz6t/A1vB5OCRe7PY6'),
(10, 'Hedi',    'hedi@demo.tn',    '$2y$10$oyWI3m5BkWV2UeH2kKziHuwBc0DkQJeei0zGz6t/A1vB5OCRe7PY6');

INSERT INTO groupes (id, nom, createur_id) VALUES
(1, 'Coloc Rue de Marseille', 1),
(2, 'Week-end Tabarka',       5),
(3, 'Projet binôme PHP',      8);

INSERT INTO membres (groupe_id, user_id) VALUES
(1, 1), (1, 2), (1, 3), (1, 4),
(2, 5), (2, 6), (2, 7), (2, 1),
(3, 8), (3, 9);

INSERT INTO depenses (groupe_id, payeur_id, description, montant, date_depense) VALUES
(1, 1, 'Loyer novembre (part avancée)', 400.000, '2026-11-01'),
(1, 2, 'Facture STEG',                   86.450, '2026-11-05'),
(1, 3, 'Courses Monoprix',               62.300, '2026-11-08'),
(1, 1, 'Internet Topnet',                45.000, '2026-11-10'),
(1, 4, 'Facture SONEDE',                 38.900, '2026-11-12'),
(1, 3, 'Produits ménagers',              27.750, '2026-11-15'),
(1, 2, 'Bouteille de gaz',               19.000, '2026-11-18'),
(2, 5, 'Location maison',               300.000, '2026-10-20'),
(2, 6, 'Essence aller-retour',           90.000, '2026-10-20'),
(2, 7, 'Restaurant poisson',            120.000, '2026-10-21'),
(2, 1, 'Courses du week-end',            54.600, '2026-10-21'),
(3, 8, 'Hébergement web (1 an)',         60.000, '2026-11-20'),
(3, 9, 'Impression du rapport',          12.500, '2026-11-25');

INSERT INTO remboursements (groupe_id, de_id, a_id, montant) VALUES
(1, 4, 1, 50.000),
(2, 7, 5, 40.000);
