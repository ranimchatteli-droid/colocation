<?php
require __DIR__ . '/src/functions.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Groups.php';
require __DIR__ . '/src/Expenses.php';
requireLogin();

$pdo = getPdo();
$userId = (int) $_SESSION['user_id'];
$expenseId = (int) ($_GET['id'] ?? 0);

$expense = getExpense($pdo, $expenseId);
if (!$expense) {
    http_response_code(404);
    exit('Dépense introuvable.');
}
$groupId = (int) $expense['group_id'];
if (!isMember($pdo, $groupId, $userId)) {
    http_response_code(403);
    exit('Accès refusé.');
}

$members = getMembers($pdo, $groupId);
$memberIds = array_map('intval', array_column($members, 'id'));
$errors = [];

$description = $expense['description'];
$amountRaw = number_format($expense['amount_cents'] / 100, 2, '.', '');
$date = $expense['expense_date'];
$payerId = (int) $expense['payer_id'];
$participants = getExpenseParticipantIds($pdo, $expenseId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        updateExpense($pdo, $expenseId, $groupId, $payerId, $description,
                      (int) round((float) $amountRaw * 100), $date, $participants);
        redirect('group.php?id=' . $groupId);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifier la dépense</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>
    <p><a href="group.php?id=<?= $groupId ?>">← Retour au groupe</a></p>
    <h1>Modifier la dépense</h1>

    <?php foreach ($errors as $error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endforeach; ?>

    <form method="post">
        <label>Description <input type="text" name="description" maxlength="200" value="<?= e($description) ?>" required></label>
        <label>Montant (DT) <input type="text" name="amount" inputmode="decimal" value="<?= e($amountRaw) ?>" required></label>
        <label>Date <input type="date" name="date" value="<?= e($date) ?>" required></label>
        <label>Payé par
            <select name="payer_id">
                <?php foreach ($members as $m): ?>
                    <option value="<?= (int) $m['id'] ?>" <?= (int) $m['id'] === $payerId ? 'selected' : '' ?>>
                        <?= e($m['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <fieldset>
            <legend>Pour qui ?</legend>
            <?php foreach ($members as $m): ?>
                <label>
                    <input type="checkbox" name="participants[]" value="<?= (int) $m['id'] ?>"
                        <?= in_array((int) $m['id'], $participants, true) ? 'checked' : '' ?>>
                    <?= e($m['name']) ?>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <button type="submit">Enregistrer</button>
    </form>
</body>
</html>