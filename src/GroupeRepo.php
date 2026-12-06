<?php
// Accès aux données des tables groupes et membres.

class GroupeRepo
{
    // Crée un groupe et y ajoute son créateur comme premier membre.
    // Les deux INSERT sont dans une transaction : soit les deux réussissent, soit aucun.
    public static function creer(string $nom, int $createurId): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        $req = $pdo->prepare('INSERT INTO groupes (nom, createur_id) VALUES (?, ?)');
        $req->execute([$nom, $createurId]);
        $groupeId = (int) $pdo->lastInsertId();
        self::ajouterMembre($groupeId, $createurId);
        $pdo->commit();
        return $groupeId;
    }

    // Les groupes d'un utilisateur, avec le nombre de membres et le total dépensé.
    // JOIN : on relie groupes et membres pour ne garder que ceux de cet utilisateur.
    public static function groupesDe(int $userId): array
    {
        $sql = 'SELECT g.id, g.nom,
                       (SELECT COUNT(*) FROM membres m2 WHERE m2.groupe_id = g.id) AS nb_membres,
                       (SELECT COALESCE(SUM(d.montant), 0) FROM depenses d WHERE d.groupe_id = g.id) AS total
                FROM groupes g
                JOIN membres m ON m.groupe_id = g.id
                WHERE m.user_id = ?
                ORDER BY g.nom';
        $req = Database::pdo()->prepare($sql);
        $req->execute([$userId]);
        return $req->fetchAll();
    }

    public static function trouver(int $id): ?array
    {
        $req = Database::pdo()->prepare('SELECT * FROM groupes WHERE id = ?');
        $req->execute([$id]);
        return $req->fetch() ?: null;
    }

    // Vérifie qu'un utilisateur appartient bien au groupe (contrôle d'accès).
    public static function estMembre(int $groupeId, int $userId): bool
    {
        $req = Database::pdo()->prepare('SELECT 1 FROM membres WHERE groupe_id = ? AND user_id = ?');
        $req->execute([$groupeId, $userId]);
        return (bool) $req->fetch();
    }

    // Les membres d'un groupe (JOIN avec users pour avoir leur nom).
    public static function membres(int $groupeId): array
    {
        $sql = 'SELECT u.id, u.nom, u.email
                FROM membres m
                JOIN users u ON u.id = m.user_id
                WHERE m.groupe_id = ?
                ORDER BY u.nom';
        $req = Database::pdo()->prepare($sql);
        $req->execute([$groupeId]);
        return $req->fetchAll();
    }

    public static function ajouterMembre(int $groupeId, int $userId): void
    {
        $req = Database::pdo()->prepare('INSERT INTO membres (groupe_id, user_id) VALUES (?, ?)');
        $req->execute([$groupeId, $userId]);
    }
}
