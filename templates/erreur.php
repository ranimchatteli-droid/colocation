<section class="carte erreur-page">
    <h1>Erreur <?= e($code) ?></h1>
    <p><?= e($message) ?></p>
    <p><a class="bouton" href="<?= e(url(user_id() ? 'tableau' : 'accueil')) ?>">Retour</a></p>
</section>
