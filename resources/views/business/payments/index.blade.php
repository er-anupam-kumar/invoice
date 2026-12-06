@extends('layouts.app')
@section('title', 'Payments')
@section('content')
<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('business.payments.create') }}" class="btn btn-primary">Receive payment</a>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Date</th><th>Customer</th><th>Invoice</th><th>Method / reference</th><th>Amount</th></tr></thead>
            <tbody>
                @forelse($payments as $payment)
                    @php
                        $allocation = $payment->allocations->first();
                    @endphp
                    <tr>
                        <td>{{ $payment->payment_date->format('d M Y') }}</td>
                        <td>{{ $payment->party?->name ?? 'Customer unavailable' }}</td>
                        <td>{{ $allocation?->invoice?->number ?? '-' }}</td>
                        <td>
                            <div>{{ str_replace('_', ' ', ucfirst($payment->method)) }}</div>
                            @if($payment->reference)
                                <small class="text-secondary">{{ $payment->reference }}</small>
                            @endif
                        </td>
                        <td>₹ {{ number_format((float) $payment->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-5 text-secondary">No payments recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $payments->links() }}</div>
</div>
@endsection
