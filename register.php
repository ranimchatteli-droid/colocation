<?php
require __DIR__ . '/src/functions.php';
require __DIR__ . '/src/Database.php';

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '') {
        $errors[] = 'Le nom est obligatoire.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide.";
    }
    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }

    if (!$errors) {
        $pdo = getPdo();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $errors[] = 'Cet email est déjà utilisé.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            redirect('login.php?registered=1');
        }
    }
}

$pageTitle = 'Inscription';
$showNav = false;
$mainClass = 'auth-main';
$pageClass = 'page-auth';
require __DIR__ . '/templates/header.php';
?>
<div class="auth">
    <aside class="auth-brand">
        <a class="brand" href="index.php"><?= brandMark() ?>Colocation</a>
        <p class="auth-line">Chacun avance, l'appli équilibre.</p>
    </aside>

    <section class="auth-form">
        <div class="auth-card">
            <h1>Créer un compte</h1>

            <?php if ($errors): ?>
                <div class="alert" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <label class="field">Nom
                    <input type="text" name="name" value="<?= e($name) ?>" autocomplete="name" required>
                </label>
                <label class="field">Email
                    <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
                </label>
                <label class="field">Mot de passe (8 caractères minimum)
                    <input type="password" name="password" minlength="8" autocomplete="new-password" required>
                </label>
                <button class="btn" type="submit">Créer mon compte</button>
            </form>

            <p class="alt">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
        </div>
    </section>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
