-- Mot de passe de tous les comptes de démo : password
INSERT INTO users (name, email, password_hash) VALUES
('Oula',  'oula@example.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Sara', 'sara@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Ranim', 'ranim@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Lina', 'lina@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO groupes (name, created_by) VALUES ('Appart Lac 2', 1);

INSERT INTO group_members (group_id, user_id) VALUES (1,1),(1,2),(1,3),(1,4);

INSERT INTO expenses (group_id, payer_id, description, amount_cents, expense_date) VALUES
(1, 1, 'Courses Carrefour',     8000, '2026-11-02'),
(1, 2, 'Internet',              4000, '2026-11-03'),
(1, 3, 'Electricité STEG',      6400, '2026-11-05'),
(1, 4, 'Eau SONEDE',            2400, '2026-11-06'),
(1, 1, 'Courses Monoprix',      5200, '2026-11-09'),
(1, 2, 'Produits ménage',       1600, '2026-11-11'),
(1, 3, 'Pizza soirée',          7200, '2026-11-14'),
(1, 4, 'Gaz',                   3600, '2026-11-16'),
(1, 1, 'Courses marché',        4400, '2026-11-20'),
(1, 2, 'Abonnement Netflix',    2000, '2026-11-22'),
(1, 3, 'Cadeau anniversaire Sara', 6000, '2026-11-25');

-- Dépenses 1 à 10 : partagées en 4 parts égales
INSERT INTO expense_shares (expense_id, user_id, share_cents)
SELECT e.id, gm.user_id, e.amount_cents / 4
FROM expenses e
JOIN group_members gm ON gm.group_id = e.group_id
WHERE e.id <= 10;

-- Dépense 11 : cadeau pour Sara, partagé entre Oula, Ranim et Lina seulement
INSERT INTO expense_shares (expense_id, user_id, share_cents) VALUES
(11, 1, 2000), (11, 3, 2000), (11, 4, 2000);