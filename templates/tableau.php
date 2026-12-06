<h1>Mes groupes</h1>

<?php if (!$groupes): ?>
    <p class="carte">Vous n'avez encore aucun groupe. Créez-en un ci-dessous !</p>
<?php else: ?>
    <ul class="liste-groupes">
        <?php foreach ($groupes as $g): ?>
            <li class="carte">
                <h2><a href="<?= e(url('groupe', ['id' => $g['id']])) ?>"><?= e($g['nom']) ?></a></h2>
                <p><?= e($g['nb_membres']) ?> membre(s) · <?= e(en_dinars(en_millimes($g['total']))) ?> dépensés</p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<section class="carte">
    <h2>Nouveau groupe</h2>
    <form method="post" action="<?= e(url('groupe_creer')) ?>" data-valider novalidate class="en-ligne-form">
        <div class="champ">
            <label for="nom">Nom du groupe</label>
            <input type="text" id="nom" name="nom" required minlength="2" maxlength="80"
                    value="<?= e($nom) ?>">
            <p class="erreur" data-erreur-pour="nom"><?= e($erreur ?? '') ?></p>
        </div>
        <button type="submit" class="bouton">Créer</button>
    </form>
</section>
