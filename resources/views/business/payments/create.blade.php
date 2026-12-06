@extends('layouts.app')
@section('title', 'Receive payment')
@section('content')
@if($invoices->isEmpty())
    <div class="alert alert-info">There are no outstanding invoices available to receive payment.</div>
@endif
<div class="card">
    <div class="card-header bg-white fw-semibold">Record customer receipt</div>
    <div class="card-body">
        <form method="POST" action="{{ route('business.payments.store') }}" class="row g-3">
            @csrf
            <div class="col-md-6">
                <label class="form-label">Outstanding invoice</label>
                <select name="invoice_id" id="payment-invoice" class="form-select" required>
                    <option value="">Select invoice</option>
                    @foreach($invoices as $invoice)
                        <option value="{{ $invoice->id }}" data-balance="{{ $invoice->balance_due }}" @selected(old('invoice_id') == $invoice->id)>
                            {{ $invoice->number }} · {{ $invoice->customer?->name ?? 'Customer' }} · Due ₹ {{ number_format((float) $invoice->balance_due, 2) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Amount received</label>
                <input type="number" step="0.01" min="0.01" name="amount" id="payment-amount" class="form-control" value="{{ old('amount') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Payment date</label>
                <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Method</label>
                <select name="method" class="form-select" required>
                    @foreach(['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'upi' => 'UPI', 'cheque' => 'Cheque', 'card' => 'Card', 'other' => 'Other'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('method', 'cash') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Reference</label>
                <input name="reference" class="form-control" value="{{ old('reference') }}" placeholder="Transaction / cheque number">
            </div>
            <div class="col-md-5">
                <label class="form-label">Notes</label>
                <input name="notes" class="form-control" value="{{ old('notes') }}">
            </div>
            @if($errors->any())
                <div class="col-12"><div class="alert alert-danger mb-0">{{ $errors->first() }}</div></div>
            @endif
            <div class="col-12">
                <button class="btn btn-primary" @disabled($invoices->isEmpty())>Save payment</button>
                <a href="{{ route('business.payments.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
<script>
const paymentInvoice = document.getElementById('payment-invoice');
const paymentAmount = document.getElementById('payment-amount');

function updatePaymentLimit() {
    const balanceDue = Number(paymentInvoice.selectedOptions[0]?.dataset.balance || 0);
    paymentAmount.max = balanceDue.toFixed(2);
}

paymentInvoice.addEventListener('change', updatePaymentLimit);
updatePaymentLimit();
</script>
@endsection
