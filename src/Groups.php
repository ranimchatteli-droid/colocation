<?php
function getUserGroups(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT g.id, g.name
         FROM groupes g
         JOIN group_members gm ON gm.group_id = g.id
         WHERE gm.user_id = ?
         ORDER BY g.name'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function createGroup(PDO $pdo, string $name, int $userId): int
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO groupes (name, created_by) VALUES (?, ?)');
        $stmt->execute([$name, $userId]);
        $groupId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare('INSERT INTO group_members (group_id, user_id) VALUES (?, ?)');
        $stmt->execute([$groupId, $userId]);

        $pdo->commit();
        return $groupId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function isMember(PDO $pdo, int $groupId, int $userId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?');
    $stmt->execute([$groupId, $userId]);
    return (bool) $stmt->fetch();
}

function getGroup(PDO $pdo, int $groupId): ?array
{
    $stmt = $pdo->prepare('SELECT id, name FROM groupes WHERE id = ?');
    $stmt->execute([$groupId]);
    return $stmt->fetch() ?: null;
}

function getMembers(PDO $pdo, int $groupId): array
{
    $stmt = $pdo->prepare(
        'SELECT u.id, u.name, u.email
         FROM users u
         JOIN group_members gm ON gm.user_id = u.id
         WHERE gm.group_id = ?
         ORDER BY u.name'
    );
    $stmt->execute([$groupId]);
    return $stmt->fetchAll();
}

// Retourne un message d'erreur, ou '' si tout va bien
function addMemberByEmail(PDO $pdo, int $groupId, string $email): string
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "L'email n'est pas valide.";
    }

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) {
        return 'Aucun utilisateur avec cet email.';
    }
    if (isMember($pdo, $groupId, (int) $user['id'])) {
        return 'Cette personne est déjà dans le groupe.';
    }

    $stmt = $pdo->prepare('INSERT INTO group_members (group_id, user_id) VALUES (?, ?)');
    $stmt->execute([$groupId, $user['id']]);
    return '';
}