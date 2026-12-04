<?php
// Solde = ce qu'on a payé - ce qu'on doit (en centimes)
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
    return $balances;
}

// Algorithme glouton : le plus gros débiteur rembourse le plus gros créancier
function minimizeTransfers(array $balances): array
{
    $creditors = [];
    $debtors = [];
    foreach ($balances as $b) {
        if ($b['balance'] > 0) {
            $creditors[] = ['name' => $b['name'], 'amount' => $b['balance']];
        } elseif ($b['balance'] < 0) {
            $debtors[] = ['name' => $b['name'], 'amount' => -$b['balance']];
        }
    }

    $byAmountDesc = fn($a, $b) => $b['amount'] <=> $a['amount'];
    $transfers = [];

    while ($creditors && $debtors) {
        usort($creditors, $byAmountDesc);
        usort($debtors, $byAmountDesc);

        $amount = min($debtors[0]['amount'], $creditors[0]['amount']);
        $transfers[] = [
            'from'   => $debtors[0]['name'],
            'to'     => $creditors[0]['name'],
            'amount' => $amount,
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