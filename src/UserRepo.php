<?php
// Accès aux données de la table users.
// Règle de sécurité n°4 : toutes les requêtes utilisent prepare() puis execute().

class UserRepo
{
    public static function trouverParEmail(string $email): ?array
    {
        $req = Database::pdo()->prepare('SELECT * FROM users WHERE email = ?');
        $req->execute([$email]);
        return $req->fetch() ?: null;
    }

    public static function trouverParId(int $id): ?array
    {
        $req = Database::pdo()->prepare('SELECT id, nom, email FROM users WHERE id = ?');
        $req->execute([$id]);
        return $req->fetch() ?: null;
    }

    // Règle de sécurité n°2 : le mot de passe est haché avec password_hash().
    public static function creer(string $nom, string $email, string $motDePasse): int
    {
        $req = Database::pdo()->prepare('INSERT INTO users (nom, email, mot_de_passe) VALUES (?, ?, ?)');
        $req->execute([$nom, $email, password_hash($motDePasse, PASSWORD_DEFAULT)]);
        return (int) Database::pdo()->lastInsertId();
    }
}
