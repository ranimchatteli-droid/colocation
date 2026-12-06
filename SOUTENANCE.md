# Préparer la soutenance (12 minutes)

> Fichier d'entraînement pour le binôme. Ne le mettez pas dans le dépôt Git rendu (ou supprimez-le avant).

La soutenance a 3 parties : **démo (4 min)**, **questions individuelles (5 min)**, **modification en direct (3 min)**.
La règle n°4 du cahier des charges : *code non compris = code non compté*. Chacun de vous doit pouvoir répondre seul.

---

## 1. La démo (4 minutes) : le script

| Temps | Ce que vous montrez | Ce que vous dites |
| --- | --- | --- |
| 0:00 | Page d'accueil | « PartaColoc sert aux colocataires : chacun avance des dépenses et l'application calcule qui doit combien à qui. » |
| 0:30 | Connexion avec youssef@demo.tn | « Les mots de passe sont hachés avec password_hash. » |
| 0:45 | Mes groupes → « Coloc Rue de Marseille » | « Voici la mécanique centrale : les soldes en graphique SVG fait main, et les virements conseillés. » |
| 1:30 | Ajouter une dépense (ex : 120 DT payés par Sarra) | « Le formulaire est validé en JavaScript puis en PHP. » Montrer que le graphique change. |
| 2:15 | Expliquer le résultat | « 4 membres, mais seulement 3 virements au lieu de 6 : l'algorithme glouton fait au plus n−1 virements. » |
| 2:45 | Cliquer « Marquer comme payé » | « C'est un fetch en JSON : la page ne se recharge pas. » Ouvrir les DevTools → onglet Réseau pour le montrer. |
| 3:20 | Taper `?page=groupe&id=3` dans l'URL | « Youssef n'est pas membre de ce groupe : erreur 403. Le contrôle est fait côté serveur. » |
| 3:45 | Filtre des dépenses (taper « STEG ») | « Filtre en JavaScript, sans requête au serveur. » |

---

## 2. Les questions individuelles : réponses à connaître

### Architecture

**« Par où passe une requête ? »**
Toujours par `index.php`. Il lit `$_GET['page']`, cherche la page dans le tableau `$routes`, vérifie la méthode (GET/POST), puis appelle la fonction correspondante dans `src/controllers.php`.

**« Où arrivent les données de ce formulaire ? » (ajout de dépense)**
Le formulaire envoie en POST vers `index.php?page=depense_ajouter`. Le routeur appelle `page_depense_ajouter()` dans `src/controllers.php`. Elle lit `$_POST` avec `post()`, valide chaque champ, puis appelle `DepenseRepo::ajouter()` qui fait l'INSERT.

**« À quoi sert render() ? »**
Dans `src/helpers.php`. Elle transforme le tableau de données en variables (`extract`), exécute le template dans un tampon (`ob_start` / `ob_get_clean`), puis place ce HTML dans `templates/layout.php` (variable `$contenu`).

**« Pourquoi des classes Repo ? »**
Pour séparer l'accès à la base du reste du code. Toutes les requêtes SQL sont dans `UserRepo`, `GroupeRepo` et `DepenseRepo` : si la base change, on ne modifie que ces fichiers.

### Sécurité

**« Que se passe-t-il si je supprime ce prepare et que je colle la variable dans le SQL ? »**
Injection SQL. Exemple : un email `' OR '1'='1` dans `"SELECT * FROM users WHERE email = '$email'"` change le sens de la requête. Avec `prepare` + `execute`, la valeur est envoyée séparément et n'est jamais interprétée comme du SQL.

**« Où est vérifié que cette page est protégée ? »**
Au début de chaque fonction de page protégée : `$uid = require_login();` (dans `src/helpers.php`). Si l'utilisateur n'est pas connecté, il est redirigé vers la connexion. Pour un groupe, `groupe_autorise()` vérifie en plus que le groupe existe (404) et que l'utilisateur en est membre (403).

**« Pourquoi vérifier en PHP si le JavaScript vérifie déjà ? »**
Le JavaScript peut être désactivé ou contourné (DevTools, curl, Postman). Seule la vérification côté serveur protège vraiment. Le JavaScript sert au confort de l'utilisateur.

**« À quoi sert e() ? »**
`htmlspecialchars` : transforme `<` en `&lt;`, etc. Si quelqu'un s'inscrit avec le nom `<script>alert(1)</script>`, le code s'affiche comme du texte au lieu d'être exécuté (protection XSS). Testez-le devant le jury : ça marche.

**« Comment les mots de passe sont stockés ? »**
`password_hash()` dans `UserRepo::creer()` : on stocke un hash (avec un sel aléatoire), jamais le mot de passe. À la connexion, `password_verify()` dans `page_connexion()` compare le mot de passe tapé au hash.

**« Pourquoi le même message pour un email inconnu et un mauvais mot de passe ? »**
Pour ne pas révéler à un attaquant quels emails sont inscrits.

**« Pourquoi session_regenerate_id(true) ? »**
Après la connexion, on change l'identifiant de session pour éviter qu'un attaquant réutilise un identifiant qu'il connaissait avant (fixation de session).

**« Qui peut supprimer une dépense ? »**
Seulement le payeur ou le créateur du groupe. C'est vérifié dans `page_depense_supprimer()`, côté serveur. Le bouton est aussi caché dans le template, mais ce n'est pas ça qui protège.

### Base de données

**« Montrez un JOIN. »**
`DepenseRepo::parGroupe()` : `depenses JOIN users ON users.id = depenses.payeur_id` pour afficher le nom du payeur. Et `DepenseRepo::remboursements()` fait deux JOIN sur `users` (un pour celui qui paie, un pour celui qui reçoit).

**« À quoi sert la table membres ? »**
C'est une table de liaison : un utilisateur peut être dans plusieurs groupes, et un groupe a plusieurs utilisateurs (relation N-N). Sa clé primaire (`groupe_id`, `user_id`) empêche d'ajouter deux fois la même personne.

**« Pourquoi DECIMAL(10,3) et pas FLOAT ? »**
Les montants en dinars ont 3 décimales (les millimes). FLOAT fait des erreurs d'arrondi ; DECIMAL stocke la valeur exacte.

**« Pourquoi une transaction dans GroupeRepo::creer() ? »**
On fait 2 INSERT (le groupe, puis le créateur comme membre). La transaction garantit que soit les deux réussissent, soit aucun.

### La mécanique centrale

**« Expliquez le calcul. »**
`Equilibre::soldes()` : solde = payé − part (total / nombre de membres), corrigé par les remboursements. `Equilibre::minimiser()` : tant qu'il reste des débiteurs et des créanciers, le plus gros débiteur paie le plus gros créancier le minimum des deux montants. Une personne au moins tombe à zéro à chaque tour, donc au plus n−1 virements.

**« Pourquoi calculer en millimes ? »**
En informatique, 0.1 + 0.2 ne vaut pas exactement 0.3. En convertissant en entiers (millimes), les calculs sont exacts. `en_millimes()` et `en_dinars()` sont dans `src/helpers.php`.

**« Que se passe-t-il si 100 DT sont partagés entre 3 ? »**
100 000 millimes / 3 = 33 333, reste 1. Le premier membre paie 33 334, les autres 33 333. Le total retombe exactement sur 100 000.

### JavaScript et fetch

**« Ouvrez les DevTools et montrez la requête quand je clique ici. »**
F12 → onglet **Réseau** (Network) → filtre **Fetch/XHR** → cliquer « Marquer comme payé ». On voit `index.php?page=api_rembourser` en POST, la charge utile JSON (onglet Payload), et la réponse `{"ok":true}`. Juste après, une requête GET `api_soldes` renvoie les nouveaux soldes.

**« Pourquoi textContent et pas innerHTML ? »**
`textContent` affiche le texte tel quel. `innerHTML` interpréterait du HTML contenu dans un nom : c'est une faille XSS.

**« Comment le graphique est dessiné ? »**
`dessinerGraphique()` dans `assets/app.js` crée des éléments SVG avec `document.createElementNS` : une ligne pour le zéro, puis pour chaque membre un texte (nom), un rectangle (longueur proportionnelle au solde, à droite si positif, à gauche si négatif) et un texte pour le montant.

---

## 3. Modifications en direct : entraînez-vous

Refaites chacune **au moins une fois avant la soutenance**, sans regarder. Pour une modification qui touche un formulaire, il y a presque toujours **5 étapes** :
1. **Base** (ALTER TABLE) → 2. **Template** (le champ HTML) → 3. **Contrôleur** (lire + valider) → 4. **Repo** (la requête SQL) → 5. **Affichage**.

### Modification A : ajouter une « catégorie » à une dépense (la plus probable)

**1. Base** (phpMyAdmin → SQL) :
```sql
ALTER TABLE depenses ADD categorie VARCHAR(30) NOT NULL DEFAULT 'Autre';
```

**2. Template** `templates/groupe.php`, dans le formulaire « Ajouter une dépense », avant le bouton :
```php
<div class="champ">
    <label for="categorie">Catégorie</label>
    <select id="categorie" name="categorie">
        <option>Loyer</option>
        <option>Factures</option>
        <option>Courses</option>
        <option>Autre</option>
    </select>
    <p class="erreur" data-erreur-pour="categorie"><?= e($erreurs['categorie'] ?? '') ?></p>
</div>
```
(Sans la ligne `<p class="erreur" ...>`, le message d'erreur du serveur ne s'affiche nulle part : c'est l'oubli classique.)

**3. Contrôleur** `src/controllers.php`, dans `page_depense_ajouter()` :
```php
$categorie = post('categorie');
if (!in_array($categorie, ['Loyer', 'Factures', 'Courses', 'Autre'], true)) {
    $erreurs['categorie'] = 'Catégorie invalide.';
}
```
et changer l'appel : `DepenseRepo::ajouter($gid, $payeurId, $description, $montant, $date, $categorie);`

**4. Repo** `src/DepenseRepo.php`, dans `ajouter()` : ajouter le paramètre `string $categorie`, puis :
```php
$sql = 'INSERT INTO depenses (groupe_id, payeur_id, description, montant, date_depense, categorie) VALUES (?, ?, ?, ?, ?, ?)';
$req->execute([$groupeId, $payeurId, $description, $montant, $date, $categorie]);
```

**5. Affichage** : dans `DepenseRepo::parGroupe()`, ajouter `d.categorie` au SELECT. Dans le tableau de `templates/groupe.php`, ajouter `<th scope="col">Catégorie</th>` dans l'en-tête et `<td><?= e($d['categorie']) ?></td>` dans chaque ligne.

### Modification B : ajouter un numéro de téléphone à l'inscription

1. `ALTER TABLE users ADD telephone VARCHAR(20) NULL;`
2. `templates/inscription.php` : un `<input type="tel" id="telephone" name="telephone">` dans un bloc `champ`.
3. `page_inscription()` : `$tel = post('telephone');` puis valider : `if ($tel !== '' && !preg_match('/^[0-9 +]{8,20}$/', $tel)) { $erreurs['telephone'] = 'Numéro invalide.'; }`
4. `UserRepo::creer()` : ajouter le paramètre et la colonne dans l'INSERT (`?` en plus dans VALUES, la variable en plus dans `execute`).

### Modification C : mot de passe de 10 caractères minimum

- PHP : dans `page_inscription()`, remplacer `strlen($mdp) < 8` par `< 10` et le message.
- HTML : dans `templates/inscription.php`, `minlength="10"` (le JavaScript lit cet attribut, rien d'autre à changer).

### Modification D : afficher la date de création d'un groupe dans « Mes groupes »

1. `GroupeRepo::groupesDe()` : ajouter `g.cree_le` dans le SELECT.
2. `templates/tableau.php` : `<p>Créé le <?= e(date('d/m/Y', strtotime($g['cree_le']))) ?></p>`

### Modification E : interdire une dépense de plus de 5 000 DT

Dans `page_depense_ajouter()`, après la vérification du montant :
```php
elseif ((float) $montant > 5000) {
    $erreurs['montant'] = 'Le montant ne peut pas dépasser 5 000 DT.';
}
```
(Avec `elseif`, il faut l'accrocher au `if` du montant : transformez le `if` existant en `if … elseif …`.)

### Modification F : compter les dépenses de chaque membre

Dans `GroupeRepo::membres()` :
```php
$sql = 'SELECT u.id, u.nom, u.email,
               (SELECT COUNT(*) FROM depenses d WHERE d.groupe_id = m.groupe_id AND d.payeur_id = u.id) AS nb_depenses
        FROM membres m JOIN users u ON u.id = m.user_id
        WHERE m.groupe_id = ? ORDER BY u.nom';
```
Puis dans `templates/groupe.php` : `<?= e($m['nb_depenses']) ?> dépense(s)`.

---

## 4. Les pièges à éviter le jour J

- **Git** : le cahier des charges exige des commits **réguliers des deux membres**. Ne faites pas un seul gros commit à la fin. Chacun commite ses propres parties, avec des messages clairs (`Ajout du calcul des soldes`, `Validation du formulaire de dépense`…).
- **config.php** n'est pas dans Git : seul `config.example.php` y est.
- Remplissez la section « Qui a fait quoi » du README avec la vérité : le jury pose les questions en conséquence.
- Avant la soutenance, réimportez `schema.sql` puis `seed.sql` pour repartir de données propres.
- Si une modification en direct casse quelque chose : lisez le message d'erreur à voix haute et expliquez ce que vous cherchez. Le jury note aussi la démarche.
