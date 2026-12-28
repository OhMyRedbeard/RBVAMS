<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinanceEntry;
use App\Services\Finance;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    public function index(Finance $finance): View
    {
        $totals = $finance->totals();

        $entries = FinanceEntry::query()
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->paginate(15);

        $categories = FinanceEntry::categories();

        return view('admin::finances.index', compact('totals', 'entries', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $type = (string) $request->input('type');

        $data = $request->validate([
            'type' => ['required', Rule::in([FinanceEntry::TYPE_INCOME, FinanceEntry::TYPE_EXPENSE])],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'amount.min' => 'Enter an amount of at least 0.01.',
            'occurred_on.before_or_equal' => 'The transaction date cannot be in the future.',
        ], [
            'type' => 'transaction type',
            'description' => 'description',
            'amount' => 'amount',
            'occurred_on' => 'date',
        ]);

        $category = $request->validate([
            'category' => ['required', 'string', Rule::in(FinanceEntry::categoriesFor($type))],
        ], [
            'category.in' => 'Choose a valid category for this transaction type.',
        ], [
            'category' => 'category',
        ]);

        FinanceEntry::query()->create([
            'type' => $type,
            'category' => $category['category'],
            'description' => trim($data['description']),
            'amount' => number_format((float) $data['amount'], 2, '.', ''),
            'occurred_on' => $data['occurred_on'],
            'source' => FinanceEntry::SOURCE_MANUAL,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.finances.index')
            ->with('success', $type === FinanceEntry::TYPE_EXPENSE ? 'Expense recorded in the company ledger.' : 'Income recorded in the company ledger.');
    }

    public function destroy(FinanceEntry $entry): RedirectResponse
    {
        if (! $entry->isManual()) {
            return redirect()
                ->route('admin.finances.index')
                ->with('error', 'Fare revenue from approved PIREPs cannot be removed. Add an adjusting entry instead.');
        }

        $entry->delete();

        return redirect()
            ->route('admin.finances.index')
            ->with('success', 'Manual entry removed from the ledger.');
    }
}
