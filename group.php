<?php
require __DIR__ . '/src/functions.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Groups.php';
require __DIR__ . '/src/Expenses.php';
require __DIR__ . '/src/Balance.php';
requireLogin();

$pdo = getPdo();
$userId = (int) $_SESSION['user_id'];
$groupId = (int) ($_GET['id'] ?? 0);

$group = getGroup($pdo, $groupId);
if (!$group) {
    http_response_code(404);
    exit('Groupe introuvable.');
}
if (!isMember($pdo, $groupId, $userId)) {
    http_response_code(403);
    exit('Accès refusé.');
}

$members = getMembers($pdo, $groupId);
$memberIds = array_map('intval', array_column($members, 'id'));
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_member') {
        $err = addMemberByEmail($pdo, $groupId, trim($_POST['email'] ?? ''));
        if ($err === '') {
            redirect('group.php?id=' . $groupId);
        }
        $errors[] = $err;

    } elseif ($action === 'add_expense') {
        $description = trim($_POST['description'] ?? '');
        $amountRaw = str_replace(',', '.', trim($_POST['amount'] ?? ''));
        $payerId = (int) ($_POST['payer_id'] ?? 0);
        $date = $_POST['date'] ?? '';
        $participants = array_unique(array_map('intval', $_POST['participants'] ?? []));

        if ($description === '' || mb_strlen($description) > 200) {
            $errors[] = 'Description obligatoire (200 caractères maximum).';
        }
        if (!is_numeric($amountRaw) || (float) $amountRaw <= 0) {
            $errors[] = 'Le montant doit être un nombre positif.';
        }
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors[] = 'Date invalide.';
        }
        if (!in_array($payerId, $memberIds, true)) {
            $errors[] = 'Le payeur doit être membre du groupe.';
        }
        if (!$participants || array_diff($participants, $memberIds)) {
            $errors[] = 'Choisissez au moins un participant du groupe.';
        }

        if (!$errors) {
            addExpense($pdo, $groupId, $payerId, $description,
                       (int) round((float) $amountRaw * 100), $date, $participants);
            redirect('group.php?id=' . $groupId);
        }

    } elseif ($action === 'delete_expense') {
        deleteExpense($pdo, (int) ($_POST['expense_id'] ?? 0), $groupId);
        redirect('group.php?id=' . $groupId);

    } elseif ($action === 'settle') {
        $fromId = (int) ($_POST['from_id'] ?? 0);
        $toId = (int) ($_POST['to_id'] ?? 0);
        $amount = (int) ($_POST['amount'] ?? 0);

        // On ne fait pas confiance au formulaire : le remboursement doit exister dans le calcul serveur
        $valid = false;
        foreach (minimizeTransfers(computeBalances($pdo, $groupId)) as $t) {
            if ($t['from_id'] === $fromId && $t['to_id'] === $toId && $t['amount'] === $amount) {
                $valid = true;
            }
        }
        if ($valid) {
            addSettlement($pdo, $groupId, $fromId, $toId, $amount);
            redirect('group.php?id=' . $groupId);
        }
        $errors[] = 'Remboursement invalide.';
    }
}

$expenses = getExpenses($pdo, $groupId);
$balances = computeBalances($pdo, $groupId);
$transfers = minimizeTransfers($balances);

$pageTitle = $group['name'];
$total = array_sum(array_map('intval', array_column($expenses, 'amount_cents')));
$maxAbs = 1; // plus grand solde en valeur absolue : sert à l'échelle des barres
foreach ($balances as $b) {
    $maxAbs = max($maxAbs, abs((int) $b['balance']));
}
require __DIR__ . '/templates/header.php';
?>
<div class="page-head">
    <a class="back" href="dashboard.php">Tous mes groupes</a>
    <h1><?= e($group['name']) ?></h1>
    <p class="meta">
        <span><?= e(plural(count($members), 'membre', 'membres')) ?></span>
        <span><?= e(plural(count($expenses), 'dépense', 'dépenses')) ?></span>
        <span>Total : <?= e(formatMoney((int) $total)) ?></span>
    </p>
    <a class="btn jump" href="#ajouter">Ajouter une dépense</a>
</div>

<?php if ($errors): ?>
    <div class="alert" role="alert">
        <?php foreach ($errors as $error): ?>
            <p><?= e($error) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="group-grid">
    <div class="main-col">

        <section aria-labelledby="h-settle">
            <h2 id="h-settle">Qui doit quoi ?</h2>
            <?php if (!$transfers): ?>
                <p class="quiet">Tout le monde est quitte. Ajoutez une dépense pour relancer le calcul.</p>
            <?php else: ?>
                <ul class="transfers">
                    <?php foreach ($transfers as $t): ?>
                        <li class="transfer">
                            <p class="sentence">
                                <span class="pn"><?= avatar($t['from'], (int) $t['from_id']) ?><strong><?= e($t['from']) ?></strong></span> doit
                                <span class="amount"><?= e(formatMoney($t['amount'])) ?></span>
                                à <span class="pn"><?= avatar($t['to'], (int) $t['to_id']) ?><strong><?= e($t['to']) ?></strong></span>
                            </p>
                            <form method="post">
                                <input type="hidden" name="action" value="settle">
                                <input type="hidden" name="from_id" value="<?= (int) $t['from_id'] ?>">
                                <input type="hidden" name="to_id" value="<?= (int) $t['to_id'] ?>">
                                <input type="hidden" name="amount" value="<?= (int) $t['amount'] ?>">
                                <button class="btn btn-quiet" type="submit">Marquer comme remboursé</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section aria-labelledby="h-bal">
            <h2 id="h-bal">Soldes</h2>
            <div class="axis" aria-hidden="true">
                <span></span>
                <span class="axis-bar"><span>Doit</span><span>À recevoir</span></span>
                <span></span>
            </div>
            <ul>
                <?php foreach ($balances as $uid => $b): ?>
                    <?php
                    $v = (int) $b['balance'];
                    $w = round(abs($v) / $maxAbs * 100, 2);   // longueur de la barre (0 à 100)
                    $x = $v < 0 ? 100 - $w : 100;              // départ : au milieu, vers la gauche si négatif
                    $cls = $v > 0 ? 'pos' : ($v < 0 ? 'neg' : 'zero');
                    ?>
                    <li class="bal-row">
                        <span class="who2"><?= avatar($b['name'], (int) $uid) ?><?= e($b['name']) ?></span>
                        <svg class="bar" viewBox="0 0 200 14" preserveAspectRatio="none" role="img"
                             aria-label="<?= e($b['name']) ?> : <?= e(formatMoney($v)) ?>">
                            <line class="mid" x1="100" y1="0" x2="100" y2="14"/>
                            <?php if ($v !== 0): ?>
                                <rect class="<?= $cls ?>" x="<?= $x ?>" y="3" width="<?= $w ?>" height="8"/>
                            <?php endif; ?>
                        </svg>
                        <span class="val <?= $cls ?>"><?= $v > 0 ? '+' : '' ?><?= e(formatMoney($v)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section aria-labelledby="h-exp">
            <div class="section-head">
                <h2 id="h-exp">Dépenses</h2>
                <?php if ($expenses): ?>
                    <input class="filter" type="search" id="filter" placeholder="Filtrer la liste" aria-label="Filtrer les dépenses">
                <?php endif; ?>
            </div>
            <?php if (!$expenses): ?>
                <p class="quiet">Aucune dépense pour le moment. Ajoutez la première avec le formulaire.</p>
            <?php else: ?>
                <table class="table" id="expenses-table">
                    <thead>
                        <tr><th>Date</th><th>Description</th><th>Payé par</th><th class="num">Montant</th><th><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expenses as $ex): ?>
                            <tr>
                                <td><?= e(date('d/m/Y', strtotime($ex['expense_date']))) ?></td>
                                <td><?= e($ex['description']) ?></td>
                                <td><span class="who2"><?= avatar($ex['payer_name'], (int) $ex['payer_id']) ?><?= e($ex['payer_name']) ?></span></td>
                                <td class="num"><?= e(formatMoney((int) $ex['amount_cents'])) ?></td>
                                <td>
                                    <div class="actions">
                                        <a href="edit_expense.php?id=<?= (int) $ex['id'] ?>">Modifier</a>
                                        <form method="post" data-confirm="Supprimer cette dépense ?">
                                            <input type="hidden" name="action" value="delete_expense">
                                            <input type="hidden" name="expense_id" value="<?= (int) $ex['id'] ?>">
                                            <button class="link-danger" type="submit">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

    </div>

    <aside>
        <div class="panel" id="ajouter">
            <h2>Ajouter une dépense</h2>
            <form method="post">
                <input type="hidden" name="action" value="add_expense">
                <label class="field">Description
                    <input type="text" name="description" maxlength="200" placeholder="Courses, internet..." required>
                </label>
                <label class="field">Montant (DT)
                    <input type="text" name="amount" inputmode="decimal" placeholder="0,00" required>
                </label>
                <label class="field">Date
                    <input type="date" name="date" value="<?= e(date('Y-m-d')) ?>" required>
                </label>
                <label class="field">Payé par
                    <select name="payer_id">
                        <?php foreach ($members as $m): ?>
                            <option value="<?= (int) $m['id'] ?>" <?= (int) $m['id'] === $userId ? 'selected' : '' ?>>
                                <?= e($m['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <fieldset class="chips">
                    <legend>Pour qui ?</legend>
                    <div class="chip-list">
                        <?php foreach ($members as $m): ?>
                            <label class="chip">
                                <input type="checkbox" name="participants[]" value="<?= (int) $m['id'] ?>" checked>
                                <?= avatar($m['name'], (int) $m['id']) ?><span class="nm"><?= e($m['name']) ?></span><span class="tick" aria-hidden="true"></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <p id="share-preview" class="preview" aria-live="polite"></p>
                <button class="btn" type="submit">Ajouter la dépense</button>
            </form>
        </div>

        <div class="panel">
            <h2>Membres</h2>
            <ul class="members">
                <?php foreach ($members as $m): ?>
                    <li>
                        <?= avatar($m['name'], (int) $m['id']) ?>
                        <span class="info"><?= e($m['name']) ?><span class="email"><?= e($m['email']) ?></span></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <form method="post" class="row-form">
                <input type="hidden" name="action" value="add_member">
                <label class="sr-only" for="member-email">Email du nouveau membre</label>
                <input type="email" id="member-email" name="email" placeholder="email@exemple.com" required>
                <button class="btn btn-quiet" type="submit">Ajouter</button>
            </form>
        </div>
    </aside>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
