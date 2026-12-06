<?php
// ============================================================
// POINT D'ENTRÉE UNIQUE : toutes les requêtes passent par ce fichier.
// index.php?page=groupe&id=3  =>  appelle la fonction page_groupe()
// ============================================================

declare(strict_types=1);

// Cookie de session protégé : inaccessible au JavaScript (httponly).
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

require __DIR__ . '/src/helpers.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/UserRepo.php';
require __DIR__ . '/src/GroupeRepo.php';
require __DIR__ . '/src/DepenseRepo.php';
require __DIR__ . '/src/Equilibre.php';
require __DIR__ . '/src/controllers.php';

// Le routeur : nom de la page => [méthode HTTP autorisée, fonction à appeler]
$routes = [
    'accueil'           => ['GET',  'page_accueil'],
    'inscription'       => ['ANY',  'page_inscription'],
    'connexion'         => ['ANY',  'page_connexion'],
    'deconnexion'       => ['POST', 'page_deconnexion'],
    'tableau'           => ['GET',  'page_tableau'],
    'groupe_creer'      => ['POST', 'page_groupe_creer'],
    'groupe'            => ['GET',  'page_groupe'],
    'depense_ajouter'   => ['POST', 'page_depense_ajouter'],
    'depense_supprimer' => ['POST', 'page_depense_supprimer'],
    'membre_ajouter'    => ['POST', 'page_membre_ajouter'],
    'api_soldes'        => ['GET',  'page_api_soldes'],
    'api_rembourser'    => ['POST', 'page_api_rembourser'],
];

$page = $_GET['page'] ?? 'accueil';

try {
    if (!isset($routes[$page])) {
        abort(404, 'Page introuvable.');
    }
    [$methode, $fonction] = $routes[$page];
    if ($methode !== 'ANY' && $_SERVER['REQUEST_METHOD'] !== $methode) {
        abort(405, 'Méthode non autorisée pour cette page.');
    }
    $fonction();
} catch (PDOException $ex) {
    // On n'affiche jamais le message SQL à l'utilisateur (il pourrait révéler la structure de la base).
    error_log($ex->getMessage());
    abort(500, 'Erreur de base de données. Réessayez plus tard.');
}
