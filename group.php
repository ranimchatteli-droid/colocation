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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($group['name']) ?></title>
    <link rel="stylesheet" href="public/style.css">
    <script src="public/app.js" defer></script>
</head>
<body>
    <p><a href="dashboard.php">← Mes groupes</a></p>
    <h1><?= e($group['name']) ?></h1>

    <?php foreach ($errors as $error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endforeach; ?>

    <h2>Qui doit quoi ?</h2>
    <?php if (!$transfers): ?>
        <p>Tout le monde est quitte.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($transfers as $t): ?>
                <li>
                    <strong><?= e($t['from']) ?></strong> doit <?= e(formatMoney($t['amount'])) ?>
                    à <strong><?= e($t['to']) ?></strong>
                    <form method="post" style="display:inline; padding:0; box-shadow:none; background:none;">
                        <input type="hidden" name="action" value="settle">
                        <input type="hidden" name="from_id" value="<?= (int) $t['from_id'] ?>">
                        <input type="hidden" name="to_id" value="<?= (int) $t['to_id'] ?>">
                        <input type="hidden" name="amount" value="<?= (int) $t['amount'] ?>">
                        <button type="submit">Marquer comme remboursé</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h3>Soldes</h3>
    <ul>
        <?php foreach ($balances as $b): ?>
            <li><?= e($b['name']) ?> : <?= $b['balance'] > 0 ? '+' : '' ?><?= e(formatMoney($b['balance'])) ?></li>
        <?php endforeach; ?>
    </ul>

    <h2>Ajouter une dépense</h2>
    <form method="post">
        <input type="hidden" name="action" value="add_expense">
        <label>Description <input type="text" name="description" maxlength="200" required></label>
        <label>Montant (DT) <input type="text" name="amount" inputmode="decimal" required></label>
        <label>Date <input type="date" name="date" value="<?= e(date('Y-m-d')) ?>" required></label>
        <label>Payé par
            <select name="payer_id">
                <?php foreach ($members as $m): ?>
                    <option value="<?= (int) $m['id'] ?>" <?= (int) $m['id'] === $userId ? 'selected' : '' ?>>
                        <?= e($m['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <fieldset>
            <legend>Pour qui ?</legend>
            <?php foreach ($members as $m): ?>
                <label>
                    <input type="checkbox" name="participants[]" value="<?= (int) $m['id'] ?>" checked>
                    <?= e($m['name']) ?>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <p id="share-preview" aria-live="polite"></p>
        <button type="submit">Ajouter</button>
    </form>

    <h2>Dépenses</h2>
    <?php if (!$expenses): ?>
        <p>Aucune dépense pour le moment.</p>
    <?php else: ?>
        <input type="text" id="filter" placeholder="Filtrer les dépenses...">
        <table id="expenses-table">
            <tr><th>Date</th><th>Description</th><th>Payé par</th><th>Montant</th><th></th></tr>
            <?php foreach ($expenses as $ex): ?>
                <tr>
                    <td><?= e($ex['expense_date']) ?></td>
                    <td><?= e($ex['description']) ?></td>
                    <td><?= e($ex['payer_name']) ?></td>
                    <td><?= e(formatMoney((int) $ex['amount_cents'])) ?></td>
                    <td>
                        <a href="edit_expense.php?id=<?= (int) $ex['id'] ?>">Modifier</a>
                        <form method="post">
                            <input type="hidden" name="action" value="delete_expense">
                            <input type="hidden" name="expense_id" value="<?= (int) $ex['id'] ?>">
                            <button type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h2>Membres</h2>
    <ul>
        <?php foreach ($members as $m): ?>
            <li><?= e($m['name']) ?> (<?= e($m['email']) ?>)</li>
        <?php endforeach; ?>
    </ul>
    <form method="post">
        <input type="hidden" name="action" value="add_member">
        <label>Ajouter par email <input type="email" name="email" required></label>
        <button type="submit">Ajouter</button>
    </form>
</body>
</html>