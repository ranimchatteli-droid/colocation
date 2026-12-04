<?php
function formatMoney(int $cents): string
{
    return number_format($cents / 100, 2, ',', ' ') . ' DT';
}

function addExpense(PDO $pdo, int $groupId, int $payerId, string $description,
                    int $amountCents, string $date, array $participantIds): void
{
    $n = count($participantIds);
    $base = intdiv($amountCents, $n);
    $rest = $amountCents % $n; // les premiers participants prennent 1 centime de plus

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO expenses (group_id, payer_id, description, amount_cents, expense_date)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$groupId, $payerId, $description, $amountCents, $date]);
        $expenseId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO expense_shares (expense_id, user_id, share_cents) VALUES (?, ?, ?)'
        );
        foreach (array_values($participantIds) as $i => $uid) {
            $stmt->execute([$expenseId, $uid, $base + ($i < $rest ? 1 : 0)]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function getExpenses(PDO $pdo, int $groupId): array
{
    $stmt = $pdo->prepare(
        'SELECT e.id, e.description, e.amount_cents, e.expense_date, u.name AS payer_name
         FROM expenses e
         JOIN users u ON u.id = e.payer_id
         WHERE e.group_id = ?
         ORDER BY e.expense_date DESC, e.id DESC'
    );
    $stmt->execute([$groupId]);
    return $stmt->fetchAll();
}

function deleteExpense(PDO $pdo, int $expenseId, int $groupId): void
{
    // Le AND group_id empêche de supprimer une dépense d'un autre groupe
    $stmt = $pdo->prepare('DELETE FROM expenses WHERE id = ? AND group_id = ?');
    $stmt->execute([$expenseId, $groupId]);
}