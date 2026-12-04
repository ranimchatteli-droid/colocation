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

$pageTitle = 'Modifier la dépense';
require __DIR__ . '/templates/header.php';
?>
<div class="page-head">
    <a class="back" href="group.php?id=<?= (int) $groupId ?>">Retour au groupe</a>
    <h1>Modifier la dépense</h1>
</div>

<?php if ($errors): ?>
    <div class="alert narrow" role="alert">
        <?php foreach ($errors as $error): ?>
            <p><?= e($error) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="panel narrow">
    <form method="post">
        <label class="field">Description
            <input type="text" name="description" maxlength="200" value="<?= e($description) ?>" required>
        </label>
        <label class="field">Montant (DT)
            <input type="text" name="amount" inputmode="decimal" value="<?= e($amountRaw) ?>" required>
        </label>
        <label class="field">Date
            <input type="date" name="date" value="<?= e($date) ?>" required>
        </label>
        <label class="field">Payé par
            <select name="payer_id">
                <?php foreach ($members as $m): ?>
                    <option value="<?= (int) $m['id'] ?>" <?= (int) $m['id'] === $payerId ? 'selected' : '' ?>>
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
                        <input type="checkbox" name="participants[]" value="<?= (int) $m['id'] ?>"
                            <?= in_array((int) $m['id'], $participants, true) ? 'checked' : '' ?>>
                        <?= avatar($m['name'], (int) $m['id']) ?><span class="nm"><?= e($m['name']) ?></span><span class="tick" aria-hidden="true"></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <button class="btn" type="submit">Enregistrer</button>
    </form>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
