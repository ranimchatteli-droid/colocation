# Colocation : partage des dépenses

## Utilisateur visé et problème résolu
Application pour des colocataires (par exemple 4 étudiants dans un appartement) qui avancent chacun de l'argent pour des dépenses communes.
Problème : à la fin du mois, personne ne sait qui doit combien à qui.
WhatsApp et Excel ne suffisent pas : pas de calcul automatique, risque d'erreurs, pas d'historique clair, et beaucoup de virements inutiles.
L'application calcule le plus petit nombre de remboursements pour que tout le monde soit quitte.

## Comptes de démonstration
Mot de passe de tous les comptes : `password`

| Nom | Email |
|---|---|
| Oula | oula@example.com |
| Sara | sara@example.com |
| Ranim | ranim@example.com |
| Lina | lina@example.com |

## Installation
1. Installer XAMPP (PHP 8) et démarrer **Apache** et **MySQL**.
2. Copier le projet dans `C:\xampp\htdocs\colocation`.
3. Ouvrir `http://localhost/phpmyadmin`, créer une base `colocation` (utf8mb4_unicode_ci).
4. Importer `database/schema.sql`, puis `database/seed.sql` (onglet **Importer**).
5. Copier `config.example.php` en `config.php` et vérifier les identifiants (par défaut : `root`, mot de passe vide).
6. Ouvrir `http://localhost/colocation/` et se connecter avec un compte de démo.

## Schéma de la base
- `users` (id, name, email, password_hash)
- `groupes` (id, name, created_by → users.id)
- `group_members` (group_id → groupes.id, user_id → users.id) : clé primaire composée
- `expenses` (id, group_id → groupes.id, payer_id → users.id, description, amount_cents, expense_date)
- `expense_shares` (expense_id → expenses.id, user_id → users.id, share_cents) : part de chaque participant
- `settlements` (id, group_id → groupes.id, from_user_id → users.id, to_user_id → users.id, amount_cents) : remboursements réels

Les montants sont stockés en centimes (entiers) pour éviter les erreurs d'arrondi.

## La mécanique centrale
1. **Solde** de chaque personne = ce qu'elle a payé − ce qu'elle doit + remboursements effectués (`computeBalances`, `src/Balance.php`).
2. **Minimisation** : algorithme glouton, le plus gros débiteur rembourse le plus gros créancier, jusqu'à ce que tous les soldes soient à 0 (`minimizeTransfers`). Résultat : au maximum n−1 remboursements pour n personnes.

## Trajet d'une requête : « Ajouter une dépense »
1. L'utilisateur remplit le formulaire de `group.php` et clique sur **Ajouter**. `public/app.js` vérifie le montant et les participants avant l'envoi.
2. Le navigateur envoie un `POST` (`action=add_expense`) vers `group.php`.
3. `group.php` appelle `requireLogin()` (`src/functions.php`), puis `isMember()` (`src/Groups.php`) : l'utilisateur doit appartenir au groupe.
4. Le serveur revalide tous les champs (description, montant, date, payeur, participants).
5. `addExpense()` (`src/Expenses.php`) ouvre une transaction : `INSERT` dans `expenses`, puis un `INSERT` par participant dans `expense_shares`, via `prepare` et `execute` avec PDO.
6. `redirect()` renvoie vers `group.php?id=...`.
7. `computeBalances()` et `minimizeTransfers()` recalculent « Qui doit quoi ? », et la page s'affiche avec `e()` (htmlspecialchars) sur chaque donnée.

## Sécurité
- `e()` (htmlspecialchars) sur tout affichage.
- `password_hash` et `password_verify`.
- `requireLogin()` et `isMember()` sur chaque page protégée.
- Requêtes PDO préparées partout.

## Options Avancé réalisées
- [à compléter : graphique SVG, fetch + JSON, rôles...]

## Qui a fait quoi
- [Nom 1] : [base de données, authentification, ...]
- [Nom 2] : [interface, dépenses, ...]
- Ensemble : algorithme de calcul, README.