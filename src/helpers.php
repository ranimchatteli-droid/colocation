<?php
// Petites fonctions utilisées partout dans l'application.

// Règle de sécurité n°1 : toute donnée affichée passe par e() (protège contre le XSS).
function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

// Construit une URL vers une page : url('groupe', ['id' => 3]) => index.php?page=groupe&id=3
function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $page, array $params = []): void
{
    header('Location: ' . url($page, $params));
    exit;
}

// Messages "flash" : affichés une seule fois, sur la page suivante.
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function lire_flashs(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// Id de l'utilisateur connecté (ou null).
function user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

// Règle de sécurité n°3 : une page protégée appelle require_login() au début.
function require_login(): int
{
    if (user_id() === null) {
        flash('erreur', 'Connectez-vous pour accéder à cette page.');
        redirect('connexion');
    }
    return user_id();
}

// Affiche un template à l'intérieur du layout commun.
function render(string $template, array $donnees = []): void
{
    extract($donnees);                // ['groupe' => ...] devient la variable $groupe
    ob_start();
    require __DIR__ . '/../templates/' . $template . '.php';
    $contenu = ob_get_clean();        // le HTML du template
    require __DIR__ . '/../templates/layout.php';
}

// Arrête tout et affiche une page d'erreur (404 introuvable, 403 accès refusé...).
function abort(int $code, string $message): void
{
    http_response_code($code);
    render('erreur', ['code' => $code, 'message' => $message, 'titre' => 'Erreur ' . $code]);
    exit;
}

// Renvoie une réponse JSON (pour les appels fetch).
function json(array $donnees, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees);
    exit;
}

// Lit un champ de formulaire POST, sans espaces autour.
function post(string $cle): string
{
    return trim((string) ($_POST[$cle] ?? ''));
}

// Conversion dinars <-> millimes. On calcule en millimes (entiers) pour éviter
// les erreurs d'arrondi des nombres à virgule (0.1 + 0.2 != 0.3 en informatique).
function en_millimes($dinars): int
{
    return (int) round((float) $dinars * 1000);
}

function en_dinars(int $millimes): string
{
    return number_format($millimes / 1000, 3, ',', ' ') . ' DT';
}
