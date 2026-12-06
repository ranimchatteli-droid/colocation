<section class="carte formulaire-etroit">
    <h1>Connexion</h1>

    <?php if ($erreur): ?>
        <p class="flash flash-erreur" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= e(url('connexion')) ?>" data-valider novalidate>
        <div class="champ">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?= e($email) ?>" autocomplete="email">
            <p class="erreur" data-erreur-pour="email"></p>
        </div>
        <div class="champ">
            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password">
            <p class="erreur" data-erreur-pour="mot_de_passe"></p>
        </div>
        <button type="submit" class="bouton">Se connecter</button>
    </form>
    <p>Pas encore de compte ? <a href="<?= e(url('inscription')) ?>">S'inscrire</a></p>
    <p class="discret">Compte de démo : youssef@demo.tn / demo1234</p>
</section>
