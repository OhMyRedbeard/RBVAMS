<?php

namespace App\Services;

use App\Models\FinanceEntry;
use App\Support\Money;

class Finance
{
    /**
     * Totals for the single company ledger. No pilot balances exist by design.
     *
     * @return array{income: string, expenses: string, balance: string}
     */
    public function totals(): array
    {
        $incomeCents = Money::toCents((string) FinanceEntry::query()
            ->where('type', FinanceEntry::TYPE_INCOME)
            ->sum('amount'));

        $expenseCents = Money::toCents((string) FinanceEntry::query()
            ->where('type', FinanceEntry::TYPE_EXPENSE)
            ->sum('amount'));

        return [
            'income' => Money::fromCents($incomeCents),
            'expenses' => Money::fromCents($expenseCents),
            'balance' => Money::fromCents($incomeCents - $expenseCents),
        ];
    }
}
