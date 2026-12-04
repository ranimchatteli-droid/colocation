<?php
// Solde = payé - dû + remboursements reçus/effectués (en centimes)
function computeBalances(PDO $pdo, int $groupId): array
{
    $balances = [];
    foreach (getMembers($pdo, $groupId) as $m) {
        $balances[(int) $m['id']] = ['name' => $m['name'], 'balance' => 0];
    }

    $stmt = $pdo->prepare(
        'SELECT payer_id, SUM(amount_cents) AS total
         FROM expenses WHERE group_id = ? GROUP BY payer_id'
    );
    $stmt->execute([$groupId]);
    foreach ($stmt as $row) {
        if (isset($balances[(int) $row['payer_id']])) {
            $balances[(int) $row['payer_id']]['balance'] += (int) $row['total'];
        }
    }

    $stmt = $pdo->prepare(
        'SELECT s.user_id, SUM(s.share_cents) AS total
         FROM expense_shares s
         JOIN expenses e ON e.id = s.expense_id
         WHERE e.group_id = ?
         GROUP BY s.user_id'
    );
    $stmt->execute([$groupId]);
    foreach ($stmt as $row) {
        if (isset($balances[(int) $row['user_id']])) {
            $balances[(int) $row['user_id']]['balance'] -= (int) $row['total'];
        }
    }

    $stmt = $pdo->prepare(
        'SELECT from_user_id, to_user_id, amount_cents FROM settlements WHERE group_id = ?'
    );
    $stmt->execute([$groupId]);
    foreach ($stmt as $row) {
        if (isset($balances[(int) $row['from_user_id']])) {
            $balances[(int) $row['from_user_id']]['balance'] += (int) $row['amount_cents'];
        }
        if (isset($balances[(int) $row['to_user_id']])) {
            $balances[(int) $row['to_user_id']]['balance'] -= (int) $row['amount_cents'];
        }
    }
    return $balances;
}

// Algorithme glouton : le plus gros débiteur rembourse le plus gros créancier
function minimizeTransfers(array $balances): array
{
    $creditors = [];
    $debtors = [];
    foreach ($balances as $id => $b) {
        if ($b['balance'] > 0) {
            $creditors[] = ['id' => $id, 'name' => $b['name'], 'amount' => $b['balance']];
        } elseif ($b['balance'] < 0) {
            $debtors[] = ['id' => $id, 'name' => $b['name'], 'amount' => -$b['balance']];
        }
    }

    $byAmountDesc = fn($a, $b) => $b['amount'] <=> $a['amount'];
    $transfers = [];

    while ($creditors && $debtors) {
        usort($creditors, $byAmountDesc);
        usort($debtors, $byAmountDesc);

        $amount = min($debtors[0]['amount'], $creditors[0]['amount']);
        $transfers[] = [
            'from_id' => $debtors[0]['id'],
            'to_id'   => $creditors[0]['id'],
            'from'    => $debtors[0]['name'],
            'to'      => $creditors[0]['name'],
            'amount'  => $amount,
        ];

        $debtors[0]['amount'] -= $amount;
        $creditors[0]['amount'] -= $amount;
        if ($debtors[0]['amount'] === 0) {
            array_shift($debtors);
        }
        if ($creditors[0]['amount'] === 0) {
            array_shift($creditors);
        }
    }
    return $transfers;
}