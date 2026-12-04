<?php
// Gabarit commun : début de page.
// Variables attendues : $pageTitle (texte)
// Variables facultatives : $showNav (true par défaut), $mainClass ('wrap' par défaut), $pageClass
$showNav   = $showNav   ?? true;
$mainClass = $mainClass ?? 'wrap';
$pageClass = $pageClass ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Colocation</title>
    <!-- Polices : si le réseau est coupé, le navigateur utilise les polices de secours définies dans style.css -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/style.css">
    <script src="public/app.js" defer></script>
</head>
<body class="<?= e($pageClass) ?>">
<?php if ($showNav && !empty($_SESSION['user_id'])): ?>
    <header class="topbar">
        <div class="topbar-in">
            <a class="brand" href="dashboard.php"><?= brandMark() ?>Colocation</a>
            <div class="who">
                <?= avatar($_SESSION['user_name'], (int) $_SESSION['user_id']) ?>
                <span class="who-name"><?= e($_SESSION['user_name']) ?></span>
                <a href="logout.php">Se déconnecter</a>
            </div>
        </div>
    </header>
<?php endif; ?>
<main class="<?= e($mainClass) ?>">
