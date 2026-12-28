@extends('admin::layouts.app')

@section('title', 'Finances')
@section('eyebrow', 'Airline')

@section('content')
    @php
        $oldType = old('type', 'expense') === 'income' ? 'income' : 'expense';
    @endphp

    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Finances</p>
            <h2>Finances</h2>
            <p>One ledger for the whole airline. Fare revenue arrives from approved PIREPs, and you record expenses and other income here. There is no pilot pay and there are no individual pilot wallets.</p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="adm-stat adm-stat-dark">
                <div class="adm-stat-top">
                    <span class="adm-stat-label">Company balance</span>
                    <span class="adm-stat-icon"><i class="bi bi-bank2" aria-hidden="true"></i></span>
                </div>
                <p class="adm-stat-value">{{ money($totals['balance']) }}</p>
                <p class="adm-stat-note">Total income minus total expenses. The only balance in RBVAMS.</p>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="adm-stat adm-stat-positive">
                <div class="adm-stat-top">
                    <span class="adm-stat-label">Total income</span>
                    <span class="adm-stat-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
                </div>
                <p class="adm-stat-value">{{ money($totals['income']) }}</p>
                <p class="adm-stat-note">Fares from approved PIREPs plus manually recorded other income.</p>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="adm-stat adm-stat-negative">
                <div class="adm-stat-top">
                    <span class="adm-stat-label">Total expenses</span>
                    <span class="adm-stat-icon"><i class="bi bi-graph-down-arrow" aria-hidden="true"></i></span>
                </div>
                <p class="adm-stat-value">{{ money($totals['expenses']) }}</p>
                <p class="adm-stat-note">Every cost recorded for the company: fuel, maintenance, fees and more.</p>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">Company ledger</h3>
                        <p class="adm-card-sub">All income and expenses, newest first. PIREP revenue is locked; manual entries can be removed.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    @if ($entries->isEmpty())
                        <div class="adm-empty">
                            <div class="adm-empty-icon"><i class="bi bi-journal-richtext" aria-hidden="true"></i></div>
                            <h3>The ledger is empty</h3>
                            <p>Approve a PIREP to record fare revenue, or record the airline's first expense on the right.</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table adm-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Date</th>
                                        <th scope="col">Transaction</th>
                                        <th scope="col" class="text-end">Amount</th>
                                        <th scope="col" class="text-end"><span class="visually-hidden">Remove</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($entries as $entry)
                                        <tr>
                                            <td class="text-nowrap">{{ $entry->occurred_on->format('M j, Y') }}</td>
                                            <td>
                                                <div class="adm-cell-title">{{ $entry->description }}</div>
                                                <div class="adm-cell-sub d-flex flex-wrap align-items-center gap-2 mt-1">
                                                    <span>{{ $entry->category }}</span>
                                                    <span class="adm-badge {{ $entry->source === 'pirep' ? 'adm-badge-info' : 'adm-badge-neutral' }}">{{ $entry->source === 'pirep' ? 'PIREP revenue' : 'Manual' }}</span>
                                                </div>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <span class="adm-amount {{ $entry->type === 'income' ? 'adm-amount-income' : 'adm-amount-expense' }}">
                                                    {{ $entry->type === 'income' ? '+' : '−' }}{{ money($entry->amount, true) }}
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                @if ($entry->isManual())
                                                    <form method="POST" action="{{ route('admin.finances.destroy', $entry) }}" onsubmit="return confirm('Remove this manual entry from the company ledger?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn adm-btn-ghost adm-btn-sm adm-btn-icon" title="Remove manual entry" aria-label="Remove manual entry: {{ $entry->description }}">
                                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-muted small" title="Recorded automatically from an approved PIREP"><i class="bi bi-lock" aria-hidden="true"></i><span class="visually-hidden">Locked</span></span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                @if ($entries->total() > 0)
                    <div class="adm-pagination-wrap">
                        <span class="adm-pagination-info">Showing {{ $entries->firstItem() }}–{{ $entries->lastItem() }} of {{ $entries->total() }} entries</span>
                        @if ($entries->hasPages())
                            {{ $entries->links() }}
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-4">
            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">Record a transaction</h3>
                        <p class="adm-card-sub">Manual entries post to the company ledger immediately.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    <form method="POST" action="{{ route('admin.finances.store') }}" class="adm-form adm-money-form adm-money-form-expense" novalidate>
                        @csrf
                        <input type="hidden" name="type" value="expense">
                        <h4 class="adm-money-form-title"><i class="bi bi-dash-lg" aria-hidden="true"></i> Record an expense</h4>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label" for="expense_amount">Amount <span class="adm-required" aria-hidden="true">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">{{ setting('currency.symbol', '$') }}</span>
                                    <input type="number" name="amount" id="expense_amount" value="{{ $oldType === 'expense' ? old('amount') : '' }}" min="0.01" max="999999999.99" step="0.01" required class="form-control" placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="expense_date">Date <span class="adm-required" aria-hidden="true">*</span></label>
                                <input type="date" name="occurred_on" id="expense_date" value="{{ $oldType === 'expense' ? old('occurred_on', now()->toDateString()) : now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="form-control">
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label" for="expense_category">Category <span class="adm-required" aria-hidden="true">*</span></label>
                            <select name="category" id="expense_category" required class="form-select">
                                <option value="">Choose a category…</option>
                                @foreach ($categories['expense'] as $category)
                                    <option value="{{ $category }}" @selected($oldType === 'expense' && old('category') === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="expense_description">Description <span class="adm-required" aria-hidden="true">*</span></label>
                            <input type="text" name="description" id="expense_description" value="{{ $oldType === 'expense' ? old('description') : '' }}" maxlength="255" required class="form-control" placeholder="Jet fuel uplift at KDTW">
                        </div>

                        <button type="submit" class="btn adm-btn-primary w-100">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Record expense
                        </button>
                    </form>

                    <hr class="adm-divider my-4">

                    <form method="POST" action="{{ route('admin.finances.store') }}" class="adm-form adm-money-form adm-money-form-income" novalidate>
                        @csrf
                        <input type="hidden" name="type" value="income">
                        <h4 class="adm-money-form-title"><i class="bi bi-plus-lg" aria-hidden="true"></i> Record other income</h4>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label" for="income_amount">Amount <span class="adm-required" aria-hidden="true">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">{{ setting('currency.symbol', '$') }}</span>
                                    <input type="number" name="amount" id="income_amount" value="{{ $oldType === 'income' ? old('amount') : '' }}" min="0.01" max="999999999.99" step="0.01" required class="form-control" placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="income_date">Date <span class="adm-required" aria-hidden="true">*</span></label>
                                <input type="date" name="occurred_on" id="income_date" value="{{ $oldType === 'income' ? old('occurred_on', now()->toDateString()) : now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="form-control">
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label" for="income_category">Category <span class="adm-required" aria-hidden="true">*</span></label>
                            <select name="category" id="income_category" required class="form-select">
                                <option value="">Choose a category…</option>
                                @foreach ($categories['income'] as $category)
                                    <option value="{{ $category }}" @selected($oldType === 'income' && old('category') === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="income_description">Description <span class="adm-required" aria-hidden="true">*</span></label>
                            <input type="text" name="description" id="income_description" value="{{ $oldType === 'income' ? old('description') : '' }}" maxlength="255" required class="form-control" placeholder="Weekend charter flight">
                        </div>

                        <button type="submit" class="btn adm-btn-outline w-100">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Record income
                        </button>
                    </form>

                    <div class="adm-decision-box mt-4">
                        <i class="bi bi-lightbulb me-1" aria-hidden="true"></i>
                        Fare revenue is automatic: when you approve a PIREP, the schedule's base fare is multiplied by the passengers carried and posted as income.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
