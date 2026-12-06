@extends('layouts.app')
@section('title', 'Expenses')
@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card metric h-100">
            <div class="card-body">
                <div class="text-secondary">Recorded expenses</div>
                <div class="fs-3 fw-bold">₹ {{ number_format((float) $totalExpenses, 2) }}</div>
            </div>
        </div>
    </div>
</div>
<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Record expense</div>
    <div class="card-body">
        <form method="POST" action="{{ route('business.expenses.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label">Existing category</label>
                <select name="category_id" class="form-select">
                    <option value="">Choose category or enter a new one</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">New category</label>
                <input name="category_name" class="form-control" value="{{ old('category_name') }}" placeholder="Rent, utilities, travel">
            </div>
            <div class="col-md-2">
                <label class="form-label">Expense date</label>
                <input type="date" name="expense_date" class="form-control" value="{{ old('expense_date', date('Y-m-d')) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Amount</label>
                <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Payment method</label>
                <select name="method" class="form-select" required>
                    @foreach(['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'upi' => 'UPI', 'cheque' => 'Cheque', 'card' => 'Card', 'other' => 'Other'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('method', 'cash') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Reference</label>
                <input name="reference" class="form-control" value="{{ old('reference') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Notes</label>
                <input name="notes" class="form-control" value="{{ old('notes') }}">
            </div>
            @if($errors->any())
                <div class="col-12"><div class="alert alert-danger mb-0">{{ $errors->first() }}</div></div>
            @endif
            <div class="col-12"><button class="btn btn-primary">Save expense</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Date</th><th>Category</th><th>Payment method</th><th>Reference / notes</th><th>Amount</th><th></th></tr></thead>
            <tbody>
                @forelse($expenses as $expense)
                    <tr>
                        <td>{{ $expense->expense_date->format('d M Y') }}</td>
                        <td>{{ $expense->category?->name ?? '-' }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($expense->method)) }}</td>
                        <td>
                            <div>{{ $expense->reference ?: '-' }}</div>
                            @if($expense->notes)
                                <small class="text-secondary">{{ $expense->notes }}</small>
                            @endif
                        </td>
                        <td>₹ {{ number_format((float) $expense->amount, 2) }}</td>
                        <td>
                            <form method="POST" action="{{ route('business.expenses.destroy', $expense) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this expense?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5 text-secondary">No expenses recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $expenses->links() }}</div>
</div>
@endsection
