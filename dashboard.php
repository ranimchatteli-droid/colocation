<?php
require __DIR__ . '/src/functions.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Groups.php';
requireLogin();

$pdo = getPdo();
$userId = (int) $_SESSION['user_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
        $errors[] = 'Le nom du groupe est obligatoire.';
    } elseif (mb_strlen($name) > 100) {
        $errors[] = 'Le nom est trop long (100 caractères maximum).';
    } else {
        $groupId = createGroup($pdo, $name, $userId);
        redirect('group.php?id=' . $groupId);
    }
}

$groups = getUserGroups($pdo, $userId);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes groupes</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>
    <h1>Bonjour <?= e($_SESSION['user_name']) ?></h1>
    <p><a href="logout.php">Se déconnecter</a></p>

    <h2>Mes groupes</h2>
    <?php if (!$groups): ?>
        <p>Vous n'avez pas encore de groupe.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($groups as $g): ?>
                <li><a href="group.php?id=<?= (int) $g['id'] ?>"><?= e($g['name']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h2>Créer un groupe</h2>
    <?php foreach ($errors as $error): ?>
        <p style="color:red"><?= e($error) ?></p>
    <?php endforeach; ?>
    <form method="post">
        <label>Nom du groupe <input type="text" name="name" maxlength="100" required></label>
        <button type="submit">Créer</button>
    </form>
</body>
</html>