<?php
// Les "contrôleurs" : une fonction par page.
// Chaque fonction lit la requête, vérifie, appelle les Repo, puis affiche un template
// (ou redirige, ou renvoie du JSON).

// ---------------- Pages publiques ----------------

function page_accueil(): void
{
    if (user_id() !== null) {
        redirect('tableau');
    }
    render('accueil', ['titre' => 'Bienvenue']);
}

function page_inscription(): void
{
    $erreurs = [];
    $anciens = ['nom' => '', 'email' => ''];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nom = post('nom');
        $email = strtolower(post('email'));
        $mdp = $_POST['mot_de_passe'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';
        $anciens = ['nom' => $nom, 'email' => $email];

        // Validation côté serveur (obligatoire même si le navigateur a déjà vérifié :
        // un utilisateur peut contourner le JavaScript).
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 60) {
            $erreurs['nom'] = 'Le nom doit contenir entre 2 et 60 caractères.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Adresse email invalide.';
        } elseif (UserRepo::trouverParEmail($email) !== null) {
            $erreurs['email'] = 'Cet email est déjà utilisé.';           // cas du doublon
        }
        if (strlen($mdp) < 8) {
            $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($mdp !== $confirmation) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }

        if (!$erreurs) {
            $id = UserRepo::creer($nom, $email, $mdp);
            session_regenerate_id(true);   // nouvel identifiant de session après connexion
            $_SESSION['user_id'] = $id;
            $_SESSION['nom'] = $nom;
            flash('succes', 'Bienvenue ' . $nom . ', votre compte est créé !');
            redirect('tableau');
        }
    }

    render('inscription', ['titre' => 'Inscription', 'erreurs' => $erreurs, 'anciens' => $anciens]);
}

function page_connexion(): void
{
    $erreur = null;
    $email = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = strtolower(post('email'));
        $mdp = $_POST['mot_de_passe'] ?? '';
        $user = UserRepo::trouverParEmail($email);

        // Règle de sécurité n°2 : on vérifie avec password_verify (jamais en comparant les textes).
        if ($user !== null && password_verify($mdp, $user['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['nom'] = $user['nom'];
            redirect('tableau');
        }
        // Même message dans les deux cas : on ne révèle pas si l'email existe.
        $erreur = 'Email ou mot de passe incorrect.';
    }

    render('connexion', ['titre' => 'Connexion', 'erreur' => $erreur, 'email' => $email]);
}

function page_deconnexion(): void
{
    $_SESSION = [];
    session_destroy();
    session_start();
    flash('succes', 'Vous êtes déconnecté.');
    redirect('connexion');
}

// ---------------- Pages protégées ----------------

function page_tableau(): void
{
    $uid = require_login();
    render('tableau', [
        'titre'   => 'Mes groupes',
        'groupes' => GroupeRepo::groupesDe($uid),
        'erreur'  => null,
        'nom'     => '',
    ]);
}

function page_groupe_creer(): void
{
    $uid = require_login();
    $nom = post('nom');

    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 80) {
        render('tableau', [
            'titre'   => 'Mes groupes',
            'groupes' => GroupeRepo::groupesDe($uid),
            'erreur'  => 'Le nom du groupe doit contenir entre 2 et 80 caractères.',
            'nom'     => $nom,
        ]);
        return;
    }

    $id = GroupeRepo::creer($nom, $uid);
    flash('succes', 'Groupe « ' . $nom . ' » créé. Ajoutez vos colocataires !');
    redirect('groupe', ['id' => $id]);
}

// Charge un groupe et vérifie que l'utilisateur connecté en fait partie.
// C'est ici qu'on vérifie que "l'élément appartient bien à l'utilisateur".
function groupe_autorise(int $groupeId, int $uid): array
{
    $groupe = GroupeRepo::trouver($groupeId);
    if ($groupe === null) {
        abort(404, 'Ce groupe n\'existe pas.');
    }
    if (!GroupeRepo::estMembre($groupeId, $uid)) {
        abort(403, 'Accès refusé : vous ne faites pas partie de ce groupe.');
    }
    return $groupe;
}

// Affiche la page d'un groupe (utilisée aussi pour réafficher les formulaires avec leurs erreurs).
function afficher_groupe(array $groupe, int $uid, array $erreurs = [], array $anciens = []): void
{
    render('groupe', [
        'titre'          => $groupe['nom'],
        'groupe'         => $groupe,
        'uid'            => $uid,
        'membres'        => GroupeRepo::membres((int) $groupe['id']),
        'depenses'       => DepenseRepo::parGroupe((int) $groupe['id']),
        'remboursements' => DepenseRepo::remboursements((int) $groupe['id']),
        'erreurs'        => $erreurs,
        'anciens'        => $anciens + ['description' => '', 'montant' => '', 'date' => date('Y-m-d'), 'payeur_id' => $uid, 'email' => ''],
    ]);
}

function page_groupe(): void
{
    $uid = require_login();
    $groupe = groupe_autorise((int) ($_GET['id'] ?? 0), $uid);
    afficher_groupe($groupe, $uid);
}

function page_depense_ajouter(): void
{
    $uid = require_login();
    $groupe = groupe_autorise((int) ($_POST['groupe_id'] ?? 0), $uid);
    $gid = (int) $groupe['id'];

    $description = post('description');
    $montant = str_replace(',', '.', post('montant'));
    $date = post('date');
    $payeurId = (int) ($_POST['payeur_id'] ?? 0);
    $anciens = ['description' => $description, 'montant' => post('montant'), 'date' => $date, 'payeur_id' => $payeurId];

    $erreurs = [];
    if (mb_strlen($description) < 2 || mb_strlen($description) > 120) {
        $erreurs['description'] = 'La description doit contenir entre 2 et 120 caractères.';
    }
    // Un nombre positif avec au plus 3 décimales (les millimes).
    if (!preg_match('/^\d{1,6}(\.\d{1,3})?$/', $montant) || (float) $montant <= 0) {
        $erreurs['montant'] = 'Le montant doit être un nombre positif (ex : 12.500).';
    }
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        $erreurs['date'] = 'Date invalide.';
    }
    if (!GroupeRepo::estMembre($gid, $payeurId)) {
        $erreurs['payeur_id'] = 'Le payeur doit être un membre du groupe.';
    }

    if ($erreurs) {
        afficher_groupe($groupe, $uid, $erreurs, $anciens);
        return;
    }

    DepenseRepo::ajouter($gid, $payeurId, $description, $montant, $date);
    flash('succes', 'Dépense ajoutée.');
    redirect('groupe', ['id' => $gid]);
}

function page_depense_supprimer(): void
{
    $uid = require_login();
    $depense = DepenseRepo::trouver((int) ($_POST['id'] ?? 0));
    if ($depense === null) {
        abort(404, 'Cette dépense n\'existe pas.');
    }
    $groupe = groupe_autorise((int) $depense['groupe_id'], $uid);

    // Seul celui qui a payé, ou le créateur du groupe, peut supprimer une dépense.
    if ((int) $depense['payeur_id'] !== $uid && (int) $groupe['createur_id'] !== $uid) {
        abort(403, 'Seul le payeur ou le créateur du groupe peut supprimer cette dépense.');
    }

    DepenseRepo::supprimer((int) $depense['id']);
    flash('succes', 'Dépense supprimée.');
    redirect('groupe', ['id' => $groupe['id']]);
}

function page_membre_ajouter(): void
{
    $uid = require_login();
    $groupe = groupe_autorise((int) ($_POST['groupe_id'] ?? 0), $uid);
    $gid = (int) $groupe['id'];
    $email = strtolower(post('email'));

    $erreur = null;
    $user = null;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse email invalide.';
    } else {
        $user = UserRepo::trouverParEmail($email);
        if ($user === null) {
            $erreur = 'Aucun compte avec cet email. La personne doit d\'abord s\'inscrire.';
        } elseif (GroupeRepo::estMembre($gid, (int) $user['id'])) {
            $erreur = $user['nom'] . ' fait déjà partie du groupe.';         // cas du doublon
        }
    }

    if ($erreur !== null) {
        afficher_groupe($groupe, $uid, ['email' => $erreur], ['email' => $email]);
        return;
    }

    GroupeRepo::ajouterMembre($gid, (int) $user['id']);
    flash('succes', $user['nom'] . ' a rejoint le groupe.');
    redirect('groupe', ['id' => $gid]);
}

// ---------------- API JSON (appelées en fetch par assets/app.js) ----------------

// Version JSON des contrôles d'accès : on renvoie une erreur JSON au lieu d'une page HTML.
function api_groupe_autorise(int $groupeId): int
{
    $uid = user_id();
    if ($uid === null) {
        json(['erreur' => 'Non connecté.'], 401);
    }
    if (GroupeRepo::trouver($groupeId) === null) {
        json(['erreur' => 'Groupe introuvable.'], 404);
    }
    if (!GroupeRepo::estMembre($groupeId, $uid)) {
        json(['erreur' => 'Accès refusé.'], 403);
    }
    return $uid;
}

// GET index.php?page=api_soldes&id=1  =>  soldes + virements conseillés en JSON
function page_api_soldes(): void
{
    $gid = (int) ($_GET['id'] ?? 0);
    api_groupe_autorise($gid);

    $calcul = Equilibre::calculer($gid);
    $noms = [];
    foreach ($calcul['membres'] as $m) {
        $noms[(int) $m['id']] = $m['nom'];
    }

    $membres = [];
    foreach ($calcul['soldes'] as $id => $solde) {
        $membres[] = ['id' => $id, 'nom' => $noms[$id], 'paye' => $calcul['payes'][$id] ?? 0, 'solde' => $solde];
    }
    $virements = [];
    foreach ($calcul['virements'] as $v) {
        $virements[] = $v + ['de_nom' => $noms[$v['de']], 'a_nom' => $noms[$v['a']]];
    }

    // Les montants sont envoyés en millimes (entiers) ; le JavaScript les affiche en dinars.
    json(['membres' => $membres, 'virements' => $virements, 'total' => array_sum($calcul['payes'])]);
}

// POST (JSON) index.php?page=api_rembourser  =>  enregistre un remboursement effectué
function page_api_rembourser(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json(['erreur' => 'Méthode non autorisée.'], 405);
    }
    $donnees = json_decode(file_get_contents('php://input'), true) ?? [];
    $gid = (int) ($donnees['groupe_id'] ?? 0);
    $uid = api_groupe_autorise($gid);

    $de = (int) ($donnees['de'] ?? 0);
    $a = (int) ($donnees['a'] ?? 0);
    $millimes = (int) ($donnees['montant'] ?? 0);

    if ($millimes <= 0 || $de === $a || !GroupeRepo::estMembre($gid, $de) || !GroupeRepo::estMembre($gid, $a)) {
        json(['erreur' => 'Remboursement invalide.'], 422);
    }
    // Seules les deux personnes concernées peuvent déclarer le remboursement.
    if ($uid !== $de && $uid !== $a) {
        json(['erreur' => 'Seul le payeur ou le bénéficiaire peut enregistrer ce remboursement.'], 403);
    }

    DepenseRepo::ajouterRemboursement($gid, $de, $a, number_format($millimes / 1000, 3, '.', ''));
    json(['ok' => true]);
}
