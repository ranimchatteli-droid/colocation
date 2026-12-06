<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'PartaColoc') ?> · PartaColoc</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/app.js" defer></script>
</head>
<body>
    <header class="entete">
        <a class="logo" href="<?= e(url('accueil')) ?>">Parta<span>Coloc</span></a>
        <nav aria-label="Navigation principale">
            <?php if (user_id() !== null): ?>
                <a href="<?= e(url('tableau')) ?>">Mes groupes</a>
                <span class="qui">Bonjour, <?= e($_SESSION['nom'] ?? '') ?></span>
                <form method="post" action="<?= e(url('deconnexion')) ?>" class="en-ligne">
                    <button type="submit" class="lien">Déconnexion</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('connexion')) ?>">Connexion</a>
                <a href="<?= e(url('inscription')) ?>" class="bouton petit">Inscription</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="conteneur">
        <?php foreach (lire_flashs() as $f): ?>
            <p class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></p>
        <?php endforeach; ?>

        <?= $contenu /* déjà échappé dans chaque template */ ?>
    </main>

    <footer class="pied">
        <p>PartaColoc · Projet final PHP/MySQL · iTeam University</p>
    </footer>
</body>
</html>
