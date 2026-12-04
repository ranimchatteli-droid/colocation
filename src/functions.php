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