<?php
// Connexion unique à la base de données (PDO).

class Database
{
    private static ?PDO $pdo = null;

    // Renvoie toujours la même connexion PDO (on ne se connecte qu'une fois par requête).
    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $fichier = __DIR__ . '/../config.php';
            if (!file_exists($fichier)) {
                exit('Fichier config.php manquant : copiez config.example.php en config.php et remplissez-le.');
            }
            $config = require $fichier;
            self::$pdo = new PDO($config['db_dsn'], $config['db_user'], $config['db_pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // une erreur SQL lance une exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // les lignes arrivent en tableaux associatifs
                PDO::ATTR_EMULATE_PREPARES   => false,                  // vraies requêtes préparées côté MySQL
            ]);
        }
        return self::$pdo;
    }
}
