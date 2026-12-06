<?php $estCreateur = (int) $groupe['createur_id'] === $uid; ?>

<h1><?= e($groupe['nom']) ?></h1>

<!-- ===== Mécanique centrale : rempli en JavaScript par fetch (assets/app.js) ===== -->
<section class="carte" id="equilibre" data-groupe-id="<?= e($groupe['id']) ?>" data-uid="<?= e($uid) ?>"
         aria-labelledby="titre-equilibre">
    <div class="titre-ligne">
        <h2 id="titre-equilibre">Qui doit combien à qui ?</h2>
        <button type="button" class="bouton secondaire petit" id="recalculer">Recalculer</button>
    </div>
    <p id="total-groupe" class="discret">Chargement…</p>

    <h3>Soldes</h3>
    <p class="discret">Vert : le groupe lui doit de l'argent. Rouge : il doit de l'argent au groupe.</p>
    <div id="graphique" role="img" aria-label="Graphique des soldes de chaque membre"></div>

    <h3>Virements conseillés (le minimum possible)</h3>
    <ul id="virements" class="virements" aria-live="polite"></ul>
    <noscript><p>Activez JavaScript pour voir le calcul des remboursements.</p></noscript>
</section>

<div class="grille-2">
    <!-- ===== Ajouter une dépense ===== -->
    <section class="carte">
        <h2>Ajouter une dépense</h2>
        <form method="post" action="<?= e(url('depense_ajouter')) ?>" data-valider novalidate>
            <input type="hidden" name="groupe_id" value="<?= e($groupe['id']) ?>">

            <div class="champ">
                <label for="description">Description</label>
                <input type="text" id="description" name="description" required minlength="2" maxlength="120"
                       value="<?= e($anciens['description']) ?>">
                <p class="erreur" data-erreur-pour="description"><?= e($erreurs['description'] ?? '') ?></p>
            </div>

            <div class="champ">
                <label for="montant">Montant (DT)</label>
                <input type="text" id="montant" name="montant" required inputmode="decimal"
                       data-montant  value="<?= e($anciens['montant']) ?>">
                <p class="erreur" data-erreur-pour="montant"><?= e($erreurs['montant'] ?? '') ?></p>
            </div>

            <div class="champ">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" required value="<?= e($anciens['date']) ?>">
                <p class="erreur" data-erreur-pour="date"><?= e($erreurs['date'] ?? '') ?></p>
            </div>

            <div class="champ">
                <label for="payeur_id">Payé par</label>
                <select id="payeur_id" name="payeur_id" required>
                    <?php foreach ($membres as $m): ?>
                        <option value="<?= e($m['id']) ?>" <?= (int) $m['id'] === (int) $anciens['payeur_id'] ? 'selected' : '' ?>>
                            <?= e($m['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="erreur" data-erreur-pour="payeur_id"><?= e($erreurs['payeur_id'] ?? '') ?></p>
            </div>

            <button type="submit" class="bouton">Ajouter</button>
        </form>
    </section>

    <!-- ===== Membres ===== -->
    <section class="carte">
        <h2>Membres (<?= e(count($membres)) ?>)</h2>
        <ul class="membres">
            <?php foreach ($membres as $m): ?>
                <li><?= e($m['nom']) ?> <span class="discret"><?= e($m['email']) ?></span></li>
            <?php endforeach; ?>
        </ul>

        <form method="post" action="<?= e(url('membre_ajouter')) ?>" data-valider novalidate>
            <input type="hidden" name="groupe_id" value="<?= e($groupe['id']) ?>">
            <div class="champ">
                <label for="email">Ajouter un membre (email de son compte)</label>
                <input type="email" id="email" name="email" required   value="<?= e($anciens['email']) ?>">
                <p class="erreur" data-erreur-pour="email"><?= e($erreurs['email'] ?? '') ?></p>
            </div>
            <button type="submit" class="bouton secondaire">Ajouter au groupe</button>
        </form>
    </section>
</div>

<!-- ===== Liste des dépenses ===== -->
<section class="carte">
    <div class="titre-ligne">
        <h2>Dépenses (<?= e(count($depenses)) ?>)</h2>
        <label class="filtre">
            <span class="visuellement-cache">Filtrer les dépenses</span>
            <input type="search" id="filtre-depenses" placeholder="Filtrer (ex : STEG, Sarra…)">
        </label>
    </div>

    <?php if (!$depenses): ?>
        <p>Aucune dépense pour l'instant.</p>
    <?php else: ?>
        <div class="tableau-defilant">
            <table id="table-depenses">
                <thead>
                    <tr><th scope="col">Date</th><th scope="col">Description</th><th scope="col">Payé par</th><th scope="col" class="nombre">Montant</th><th scope="col"><span class="visuellement-cache">Actions</span></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($depenses as $d): ?>
                        <tr>
                            <td><?= e(date('d/m/Y', strtotime($d['date_depense']))) ?></td>
                            <td><?= e($d['description']) ?></td>
                            <td><?= e($d['payeur']) ?></td>
                            <td class="nombre"><?= e(en_dinars(en_millimes($d['montant']))) ?></td>
                            <td>
                                <?php if ((int) $d['payeur_id'] === $uid || $estCreateur): ?>
                                    <form method="post" action="<?= e(url('depense_supprimer')) ?>" data-confirmer="Supprimer cette dépense ?">
                                        <input type="hidden" name="id" value="<?= e($d['id']) ?>">
                                        <button type="submit" class="lien danger">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p id="aucun-resultat" class="discret" hidden>Aucune dépense ne correspond au filtre.</p>
    <?php endif; ?>
</section>

<!-- ===== Historique des remboursements ===== -->
<section class="carte">
    <h2>Remboursements déjà faits</h2>
    <p id="aucun-remboursement" <?= $remboursements ? 'hidden' : '' ?>>Aucun remboursement enregistré.</p>
    <ul id="historique">
        <?php foreach ($remboursements as $r): ?>
            <li><?= e($r['de_nom']) ?> a remboursé <?= e(en_dinars(en_millimes($r['montant']))) ?> à <?= e($r['a_nom']) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
