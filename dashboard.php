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

$pageTitle = 'Mes groupes';
require __DIR__ . '/templates/header.php';
?>
<div class="page-head">
    <h1>Bonjour <?= e($_SESSION['user_name']) ?></h1>
    <p class="meta"><span><?= e(plural(count($groups), 'groupe', 'groupes')) ?></span></p>
</div>

<div class="dash-grid">
    <section aria-labelledby="h-groups">
        <h2 id="h-groups">Mes groupes</h2>
        <?php if (!$groups): ?>
            <p class="quiet">Vous n'avez pas encore de groupe. Créez-en un pour commencer à partager vos dépenses.</p>
        <?php else: ?>
            <ul class="group-list">
                <?php foreach ($groups as $g): ?>
                    <li><a href="group.php?id=<?= (int) $g['id'] ?>"><?= e($g['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <aside>
        <div class="panel">
            <h2>Créer un groupe</h2>
            <?php if ($errors): ?>
                <div class="alert" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form method="post">
                <label class="field">Nom du groupe
                    <input type="text" name="name" maxlength="100" placeholder="Appart Lac 2" required>
                </label>
                <button class="btn" type="submit">Créer le groupe</button>
            </form>
        </div>
    </aside>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
