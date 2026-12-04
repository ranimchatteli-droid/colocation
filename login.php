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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>
    <h1>Connexion</h1>

    <?php if (isset($_GET['registered'])): ?>
        <p style="color:green">Compte créé, vous pouvez vous connecter.</p>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <p style="color:red"><?= e($error) ?></p>
    <?php endforeach; ?>

    <form method="post">
        <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label><br>
        <label>Mot de passe <input type="password" name="password" required></label><br>
        <button type="submit">Se connecter</button>
    </form>

    <p><a href="register.php">Créer un compte</a></p>
</body>
</html>