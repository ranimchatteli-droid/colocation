<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Affichage sécurisé (règle 1 de sécurité)
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

// Page protégée (règle 3 de sécurité)
function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
}

// Pluriel simple : plural(2, 'membre', 'membres')
function plural(int $n, string $one, string $many): string
{
    return $n . ' ' . ($n > 1 ? $many : $one);
}

// Pastille ronde avec l'initiale ; la couleur dépend de l'id (6 couleurs)
function avatar(string $name, int $id): string
{
    $initial = mb_strtoupper(mb_substr(trim($name), 0, 1));
    return '<span class="av p' . ($id % 6) . '" aria-hidden="true">' . e($initial) . '</span>';
}

// Logo : deux cercles qui se chevauchent (partage)
function brandMark(): string
{
    return '<svg class="mark" width="30" height="20" viewBox="0 0 30 20" aria-hidden="true">'
         . '<circle class="r1" cx="10" cy="10" r="8" fill="none" stroke-width="2.5"/>'
         . '<circle class="r2" cx="20" cy="10" r="8" fill="none" stroke-width="2.5"/>'
         . '</svg>';
}
