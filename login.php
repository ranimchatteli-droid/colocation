<?php
require __DIR__ . '/src/functions.php';
require __DIR__ . '/src/Database.php';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Email et mot de passe obligatoires.';
    } else {
        $stmt = getPdo()->prepare('SELECT id, name, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            redirect('dashboard.php');
        }
        $errors[] = 'Email ou mot de passe incorrect.';
    }
}

$pageTitle = 'Connexion';
$showNav = false;
$mainClass = 'auth-main';
$pageClass = 'page-auth';
require __DIR__ . '/templates/header.php';
?>
<div class="auth">
    <aside class="auth-brand">
        <a class="brand" href="index.php"><?= brandMark() ?>Colocation</a>
        <p class="auth-line">Les comptes de la coloc, sans calculatrice.</p>
        
    </aside>

    <section class="auth-form">
        <div class="auth-card">
            <h1>Connexion</h1>

            <?php if (isset($_GET['registered'])): ?>
                <p class="notice" role="status">Compte créé, vous pouvez vous connecter.</p>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="alert" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <label class="field">Email
                    <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
                </label>
                <label class="field">Mot de passe
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
                <button class="btn" type="submit">Se connecter</button>
            </form>

            <p class="alt">Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
        </div>
    </section>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
