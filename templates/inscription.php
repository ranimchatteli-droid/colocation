<section class="carte formulaire-etroit">
    <h1>Créer un compte</h1>

    <!-- novalidate : on désactive les bulles du navigateur pour afficher nos propres messages en JS.
         Les attributs required/minlength restent utiles et sont lus par assets/app.js. -->
    <form method="post" action="<?= e(url('inscription')) ?>" data-valider novalidate>
        <div class="champ">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" required minlength="2" maxlength="60"
                   value="<?= e($anciens['nom']) ?>" autocomplete="name">
            <p class="erreur" data-erreur-pour="nom"><?= e($erreurs['nom'] ?? '') ?></p>
        </div>

        <div class="champ">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required maxlength="120"
                   value="<?= e($anciens['email']) ?>" autocomplete="email">
            <p class="erreur" data-erreur-pour="email"><?= e($erreurs['email'] ?? '') ?></p>
        </div>

        <div class="champ">
            <label for="mot_de_passe">Mot de passe (8 caractères minimum)</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required minlength="8" autocomplete="new-password">
            <p class="erreur" data-erreur-pour="mot_de_passe"><?= e($erreurs['mot_de_passe'] ?? '') ?></p>
        </div>

        <div class="champ">
            <label for="confirmation">Confirmer le mot de passe</label>
            <input type="password" id="confirmation" name="confirmation" required data-identique-a="mot_de_passe" autocomplete="new-password">
            <p class="erreur" data-erreur-pour="confirmation"><?= e($erreurs['confirmation'] ?? '') ?></p>
        </div>

        <button type="submit" class="bouton">S'inscrire</button>
    </form>
    <p>Déjà un compte ? <a href="<?= e(url('connexion')) ?>">Se connecter</a></p>
</section>
