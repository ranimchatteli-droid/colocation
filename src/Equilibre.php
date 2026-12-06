<?php
// ============================================================
// LA MÉCANIQUE CENTRALE : qui doit combien à qui ?
//
// Étape 1 - soldes()   : pour chaque membre, solde = ce qu'il a payé - sa part.
//                        solde > 0 : le groupe lui doit de l'argent (créancier)
//                        solde < 0 : il doit de l'argent au groupe (débiteur)
// Étape 2 - minimiser() : on transforme ces soldes en une liste de virements
//                        la plus courte possible (au plus n-1 virements pour n membres).
//
// Tous les calculs se font en MILLIMES (nombres entiers) pour éviter les erreurs d'arrondi.
// ============================================================

class Equilibre
{
    // Calcule tout pour un groupe : soldes + virements conseillés.
    public static function calculer(int $groupeId): array
    {
        $membres = GroupeRepo::membres($groupeId);

        $payes = [];
        foreach (DepenseRepo::totauxPayes($groupeId) as $userId => $montant) {
            $payes[$userId] = en_millimes($montant);
        }

        $rembs = [];
        foreach (DepenseRepo::remboursements($groupeId) as $r) {
            $rembs[] = ['de' => (int) $r['de_id'], 'a' => (int) $r['a_id'], 'montant' => en_millimes($r['montant'])];
        }

        $ids = array_map(fn($m) => (int) $m['id'], $membres);
        $soldes = self::soldes($ids, $payes, $rembs);
        $virements = self::minimiser($soldes);

        return ['membres' => $membres, 'payes' => $payes, 'soldes' => $soldes, 'virements' => $virements];
    }

    // Étape 1 : calcul du solde de chaque membre.
    // $ids    : ids des membres
    // $payes  : [user_id => total payé en millimes]
    // $rembs  : remboursements déjà faits [['de' => id, 'a' => id, 'montant' => millimes], ...]
    public static function soldes(array $ids, array $payes, array $rembs): array
    {
        sort($ids);
        $n = count($ids);
        if ($n === 0) {
            return [];
        }

        $total = array_sum($payes);

        // Partage à parts égales. Si le total ne se divise pas exactement,
        // les premiers membres paient 1 millime de plus (ex : 100 / 3 = 34 + 33 + 33).
        $partBase = intdiv($total, $n);
        $reste = $total - $partBase * $n;

        $soldes = [];
        foreach ($ids as $i => $id) {
            $part = $partBase + ($i < $reste ? 1 : 0);
            $soldes[$id] = ($payes[$id] ?? 0) - $part;
        }

        // Un remboursement déjà fait : celui qui donne réduit sa dette,
        // celui qui reçoit réduit ce qu'on lui doit.
        foreach ($rembs as $r) {
            if (isset($soldes[$r['de']], $soldes[$r['a']])) {
                $soldes[$r['de']] += $r['montant'];
                $soldes[$r['a']]  -= $r['montant'];
            }
        }

        return $soldes; // la somme de tous les soldes vaut toujours 0
    }

    // Étape 2 : algorithme glouton.
    // À chaque tour, le plus gros débiteur paie le plus gros créancier
    // le plus grand montant possible. Chaque tour "solde" au moins une personne,
    // donc on fait au plus n-1 virements au lieu de jusqu'à n*(n-1)/2.
    public static function minimiser(array $soldes): array
    {
        $crediteurs = [];  // ceux à qui on doit de l'argent
        $debiteurs = [];   // ceux qui doivent de l'argent
        foreach ($soldes as $id => $solde) {
            if ($solde > 0) {
                $crediteurs[$id] = $solde;
            } elseif ($solde < 0) {
                $debiteurs[$id] = -$solde;   // on stocke la dette en positif
            }
        }

        $virements = [];
        while ($crediteurs && $debiteurs) {
            arsort($crediteurs);             // trier du plus grand au plus petit
            arsort($debiteurs);
            $c = array_key_first($crediteurs);
            $d = array_key_first($debiteurs);

            $montant = min($crediteurs[$c], $debiteurs[$d]);
            $virements[] = ['de' => $d, 'a' => $c, 'montant' => $montant];

            $crediteurs[$c] -= $montant;
            $debiteurs[$d]  -= $montant;
            if ($crediteurs[$c] === 0) unset($crediteurs[$c]);
            if ($debiteurs[$d] === 0)  unset($debiteurs[$d]);
        }

        return $virements;
    }
}
