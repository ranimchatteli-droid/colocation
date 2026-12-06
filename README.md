# PartaColoc

## L'application

**Pour qui ?** Les étudiants en colocation (et les groupes d'amis en voyage ou en sortie).
**Problème résolu :** chacun avance des dépenses (loyer, STEG, SONEDE, courses…) et personne ne sait qui doit combien à qui.
**Pourquoi WhatsApp ou Excel ne suffisent pas :** un groupe WhatsApp ne calcule rien ; une feuille Excel demande des formules que personne ne maintient, et elle indique au mieux des soldes, pas les virements à faire.
PartaColoc calcule automatiquement les soldes et propose **le plus petit nombre de virements** pour que tout le monde soit quitte.

## Comptes de démonstration

Tous les comptes ont le mot de passe **`demo1234`**.

| Email | Rôle dans les données de démo |
| --- | --- |
| youssef@demo.tn | Créateur de « Coloc Rue de Marseille », membre de « Week-end Tabarka » |
| ines@demo.tn | Créatrice de « Week-end Tabarka » |
| amine@demo.tn, sarra@demo.tn, mehdi@demo.tn | Colocataires de « Coloc Rue de Marseille » |
| walid@demo.tn | Créateur de « Projet binôme PHP » (Youssef n'y a pas accès : utile pour tester le 403) |

## Installation (XAMPP / WAMP / Laragon)

1. Copier le dossier `partacoloc` dans `htdocs` (XAMPP) ou `www` (WAMP).
2. Démarrer **Apache** et **MySQL**.
3. Ouvrir **phpMyAdmin** → onglet **Importer** → importer `database/schema.sql`, puis `database/seed.sql`.
   (En ligne de commande : `mysql -u root -p < database/schema.sql` puis `mysql -u root -p < database/seed.sql`.)
4. Copier `config.example.php` en `config.php` et y mettre l'utilisateur et le mot de passe MySQL.
5. Ouvrir http://localhost/partacoloc/ dans le navigateur.

Sans XAMPP : `php -S localhost:8000` dans le dossier du projet, puis http://localhost:8000.

## Organisation du code

```
index.php              Point d'entrée unique + routeur (?page=...)
config.example.php     Modèle de configuration (config.php n'est pas dans Git)
src/
  Database.php         Connexion PDO unique
  helpers.php          e(), url(), redirect(), render(), require_login(), json(), flash()...
  UserRepo.php         Requêtes sur la table users
  GroupeRepo.php       Requêtes sur groupes et membres
  DepenseRepo.php      Requêtes sur depenses et remboursements
  Equilibre.php        LA MÉCANIQUE CENTRALE : soldes + minimisation des virements
  controllers.php      Une fonction par page (page_groupe, page_depense_ajouter, page_api_soldes...)
templates/             Les vues HTML (layout.php + une vue par page)
assets/style.css       CSS responsive, sans framework
assets/app.js          Validation, filtre, fetch vers l'API JSON, graphique SVG
database/              schema.sql et seed.sql
```

## Schéma de la base

```
users (id PK, nom, email UNIQUE, mot_de_passe, cree_le)
   │ 1
   │                                  N
   ├──────────────< membres >──────────── groupes (id PK, nom, createur_id FK→users, cree_le)
   │        (groupe_id FK, user_id FK,             │ 1
   │         PK = les deux ensemble)               │
   │ 1                                             │ N
   ├──────────────< depenses (id PK, groupe_id FK→groupes, payeur_id FK→users,
   │                          description, montant DECIMAL(10,3), date_depense)
   │
   └──────────────< remboursements (id PK, groupe_id FK→groupes, de_id FK→users,
                                    a_id FK→users, montant DECIMAL(10,3))
```

- **users ↔ groupes** : relation N-N, grâce à la table de liaison `membres`.
- **depenses** : chaque dépense appartient à un groupe et a un payeur.
- **remboursements** : chaque remboursement relie deux utilisateurs (`de_id` et `a_id`) dans un groupe.

JOIN utilisés : `GroupeRepo::membres()` (membres ⋈ users), `DepenseRepo::parGroupe()` (depenses ⋈ users), `GroupeRepo::groupesDe()` (groupes ⋈ membres), `DepenseRepo::remboursements()` (deux JOIN sur users).

## La mécanique centrale (src/Equilibre.php)

1. **Soldes** (`Equilibre::soldes`) : chaque dépense est partagée à parts égales.
   `solde = ce que j'ai payé − ma part`, corrigé par les remboursements déjà faits.
   Positif : on me doit de l'argent. Négatif : je dois de l'argent. La somme des soldes vaut toujours 0.
2. **Minimisation des virements** (`Equilibre::minimiser`) : algorithme glouton. À chaque tour, le plus gros débiteur paie au plus gros créancier le montant maximal possible. Chaque tour met au moins une personne à zéro, donc on obtient **au plus n−1 virements** pour n membres (au lieu de n(n−1)/2 si chacun remboursait chacun).
3. **Calcul en millimes** : tous les montants sont convertis en entiers (millimes) avant le calcul, pour éviter les erreurs d'arrondi des nombres à virgule. Quand un total ne se divise pas exactement, les premiers membres paient 1 millime de plus (100 / 3 = 34 + 33 + 33).

Limite connue : trouver le minimum absolu de virements est un problème très difficile dans le cas général ; l'algorithme glouton donne une solution très proche, avec la garantie de n−1 virements au maximum.

## Trajet d'une requête : « Marquer comme payé »

1. **Clic** : sur la page d'un groupe, l'utilisateur clique sur « Marquer comme payé » à côté de « Amine doit 64,400 DT à Youssef ».
2. **JavaScript** (`assets/app.js`, fonction `rembourser()`) : désactive le bouton, puis envoie avec `fetch` une requête **POST** vers `index.php?page=api_rembourser`, avec un corps JSON : `{"groupe_id":1, "de":2, "a":1, "montant":64400}`.
3. **Routeur** (`index.php`) : `session_start()`, chargement des fichiers de `src/`, puis le tableau `$routes` associe `api_rembourser` à la fonction `page_api_rembourser()` (méthode POST obligatoire, sinon 405).
4. **Contrôleur** (`src/controllers.php`, `page_api_rembourser()`) : lit le JSON avec `file_get_contents('php://input')` et `json_decode`.
5. **Contrôle d'accès** (`api_groupe_autorise()`) : vérifie la session (sinon 401), que le groupe existe (sinon 404) et que l'utilisateur en est membre avec `GroupeRepo::estMembre()` (sinon 403).
6. **Validation** : montant positif, `de` ≠ `a`, les deux sont membres du groupe (sinon 422), et l'utilisateur connecté est l'un des deux (sinon 403).
7. **Base de données** (`DepenseRepo::ajouterRemboursement()`) : `prepare('INSERT INTO remboursements ...')` puis `execute([...])`.
8. **Réponse** : `json(['ok' => true])` renvoie `{"ok":true}` avec le code 200.
9. **Retour à l'écran** (`app.js`) : le JavaScript ajoute une ligne dans l'historique, puis appelle `charger()`, qui fait un `fetch` GET vers `page=api_soldes`. Côté serveur, `page_api_soldes()` appelle `Equilibre::calculer()` et renvoie les nouveaux soldes et virements en JSON. Le JavaScript redessine le graphique SVG et la liste des virements. **La page n'est jamais rechargée.**

## Sécurité (les 4 règles)

1. **Affichage** : toute donnée affichée passe par `e()` (`htmlspecialchars`). Côté JavaScript, on utilise `textContent`, jamais `innerHTML` avec des données.
2. **Mots de passe** : `password_hash()` à l'inscription (`UserRepo::creer`), `password_verify()` à la connexion (`page_connexion`).
3. **Pages protégées** : `require_login()` au début de chaque page protégée ; `groupe_autorise()` vérifie que le groupe existe (404) et que l'utilisateur en est membre (403). Supprimer une dépense est réservé à son payeur ou au créateur du groupe.
4. **SQL** : toutes les requêtes utilisent `prepare()` puis `execute()`, jamais de variable dans la chaîne SQL.

En plus : `session_regenerate_id()` à la connexion, cookie de session `httponly`, déconnexion en POST, messages d'erreur SQL jamais affichés.

## Gestion des erreurs

| Cas | Comportement |
| --- | --- |
| Champ vide ou invalide | Message sous le champ (en JavaScript, puis revérifié en PHP) |
| Id inexistant (`?page=groupe&id=999`) | Page d'erreur 404 |
| Doublon (email déjà inscrit, membre déjà dans le groupe) | Message clair sous le champ |
| Accès refusé (groupe d'un autre) | Page d'erreur 403 |
| Page inconnue / mauvaise méthode | 404 / 405 |
| Erreur de base de données | Page 500 générique (le détail va dans le journal du serveur) |

## Options Avancé réalisées

1. **fetch + endpoint JSON** : `page=api_soldes` (GET) et `page=api_rembourser` (POST). Les soldes et les virements s'affichent et se mettent à jour sans recharger la page.
2. **Visualisation en SVG écrite à la main** : graphique des soldes en barres, centré sur zéro (`dessinerGraphique()` dans `assets/app.js`), sans bibliothèque.

## Qui a fait quoi

| Membre | Contributions |
| --- | --- |
| Youssef Hajamor | (à compléter) |
| Binôme | (à compléter) |
