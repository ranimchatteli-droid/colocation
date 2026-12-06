<?php
// Accès aux données des tables depenses et remboursements.

class DepenseRepo
{
    public static function ajouter(int $groupeId, int $payeurId, string $description, string $montant, string $date): void
    {
        $sql = 'INSERT INTO depenses (groupe_id, payeur_id, description, montant, date_depense) VALUES (?, ?, ?, ?, ?)';
        $req = Database::pdo()->prepare($sql);
        $req->execute([$groupeId, $payeurId, $description, $montant, $date]);
    }

    // Liste des dépenses d'un groupe, avec le nom du payeur (JOIN avec users).
    public static function parGroupe(int $groupeId): array
    {
        $sql = 'SELECT d.id, d.description, d.montant, d.date_depense, d.payeur_id, u.nom AS payeur
                FROM depenses d
                JOIN users u ON u.id = d.payeur_id
                WHERE d.groupe_id = ?
                ORDER BY d.date_depense DESC, d.id DESC';
        $req = Database::pdo()->prepare($sql);
        $req->execute([$groupeId]);
        return $req->fetchAll();
    }

    public static function trouver(int $id): ?array
    {
        $req = Database::pdo()->prepare('SELECT * FROM depenses WHERE id = ?');
        $req->execute([$id]);
        return $req->fetch() ?: null;
    }

    public static function supprimer(int $id): void
    {
        $req = Database::pdo()->prepare('DELETE FROM depenses WHERE id = ?');
        $req->execute([$id]);
    }

    // Total payé par chaque membre : [user_id => montant en dinars]
    public static function totauxPayes(int $groupeId): array
    {
        $sql = 'SELECT payeur_id, SUM(montant) AS total FROM depenses WHERE groupe_id = ? GROUP BY payeur_id';
        $req = Database::pdo()->prepare($sql);
        $req->execute([$groupeId]);
        $totaux = [];
        foreach ($req->fetchAll() as $ligne) {
            $totaux[(int) $ligne['payeur_id']] = $ligne['total'];
        }
        return $totaux;
    }

    // ---- Remboursements ----

    public static function ajouterRemboursement(int $groupeId, int $deId, int $aId, string $montant): void
    {
        $sql = 'INSERT INTO remboursements (groupe_id, de_id, a_id, montant) VALUES (?, ?, ?, ?)';
        $req = Database::pdo()->prepare($sql);
        $req->execute([$groupeId, $deId, $aId, $montant]);
    }

    // Remboursements du groupe : on fait 2 JOIN sur users (un pour "de", un pour "a").
    public static function remboursements(int $groupeId): array
    {
        $sql = 'SELECT r.de_id, r.a_id, r.montant, ude.nom AS de_nom, ua.nom AS a_nom
                FROM remboursements r
                JOIN users ude ON ude.id = r.de_id
                JOIN users ua  ON ua.id  = r.a_id
                WHERE r.groupe_id = ?
                ORDER BY r.id DESC';
        $req = Database::pdo()->prepare($sql);
        $req->execute([$groupeId]);
        return $req->fetchAll();
    }
}
